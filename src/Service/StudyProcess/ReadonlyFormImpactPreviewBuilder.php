<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\Material;
use App\Entity\Study;
use App\Repository\MaterialRepository;
use App\Service\StudyProcess\Diving\DivingWasteOperationCategories;
use App\Service\StudyProcess\Equipment\GeneralEquipmentPeriodFormCodes;
use App\Service\StudyProcess\Product\ProductPeriodFormCodes;
use App\Service\StudyProcess\Tour\TourPeriodFormCodes;
use App\Service\StudyProcess\Travel\TravelLegImpactCalculator;
use App\Service\StudyProcess\Waste\OfficeWasteOperationCategories;

/**
 * Rebuilds the same JSON payload shape as study-process form POST responses so read-only UIs can show impacts without saving.
 */
final class ReadonlyFormImpactPreviewBuilder
{
    public function __construct(
        private readonly TravelLegImpactCalculator $travelLegImpactCalculator,
        private readonly MaterialRepository $materialRepository,
        private readonly EmissionFactorResolver $emissionFactorResolver,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{ok: true, totalEmissions: float|null, payload: array<string, mixed>}|null
     */
    public function travelLegsResponse(Study $study, string $formCode, array $rows): ?array
    {
        if ($rows === []) {
            return null;
        }

        $computed = $this->travelLegImpactCalculator->compute($study, $formCode, $rows);

        return [
            'ok' => true,
            'totalEmissions' => $computed['totalEmissions'],
            'payload' => [
                'form' => 'travel_legs',
                'studyReferenceYear' => $computed['studyReferenceYear'],
                'legs' => $computed['legs'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $decoded Stored JSON (e.g. `{ "items": [...] }`).
     *
     * @return array{ok: true, totalEmissions: float|null, payload: array<string, mixed>}|null
     */
    public function materialPeriodResponse(Study $study, string $formCode, array $decoded): ?array
    {
        $form = $this->materialPeriodFormKey($formCode);
        if ($form === null) {
            return null;
        }

        $itemsIn = $decoded['items'] ?? null;
        if (!\is_array($itemsIn) || $itemsIn === []) {
            return null;
        }

        /** @var list<array{materialId: int, quantity: float}> $items */
        $items = [];
        foreach ($itemsIn as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $materialId = isset($row['materialId']) ? (int) $row['materialId'] : 0;
            $quantity = isset($row['quantity']) ? (float) $row['quantity'] : 0.0;
            if ($materialId <= 0 || $quantity <= 0.0) {
                continue;
            }
            $items[] = ['materialId' => $materialId, 'quantity' => $quantity];
        }

        if ($items === []) {
            return null;
        }

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];
        /** @var list<array{materialId: int, name: string, quantity: float, impactKg: float}> $linePayload */
        $linePayload = [];

        foreach ($items as $item) {
            $materialId = $item['materialId'];
            $quantity = $item['quantity'];
            $material = $this->materialRepository->find($materialId);
            if (!$material instanceof Material) {
                continue;
            }
            $code = $material->getCode();
            if ($code === null || $code === '') {
                continue;
            }

            try {
                $lineImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                    $code,
                    $quantity,
                    $study,
                    $totalsByImpactCategoryCode,
                );
            } catch (\RuntimeException) {
                continue;
            }

            $linePayload[] = [
                'materialId' => $materialId,
                'name' => (string) ($material->getName() ?? ''),
                'quantity' => $quantity,
                'impactKg' => $lineImpact,
            ];
        }

        if ($totalsByImpactCategoryCode === []) {
            return null;
        }

        $totalKg = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        return [
            'ok' => true,
            'totalEmissions' => $totalKg,
            'payload' => [
                'form' => $form,
                'studyReferenceYear' => $studyYear,
                'impactKg' => $totalKg,
                'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
                'lines' => $linePayload,
                'data' => ['items' => $items],
            ],
        ];
    }

    /**
     * @param array{categories: array<string, array{recyclingKg: float, landfillKg: float}>} $data
     *
     * @return array{ok: true, totalEmissions: float|null, payload: array<string, mixed>}|null
     */
    public function officeWasteResponse(Study $study, array $data): ?array
    {
        $categoriesIn = $data['categories'] ?? null;
        if (!\is_array($categoriesIn)) {
            return null;
        }

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];
        $recyclingHeadlineSum = 0.0;
        $landfillHeadlineSum = 0.0;
        /** @var array<string, array{recyclingImpactKg: float, landfillImpactKg: float}> $perCategory */
        $perCategory = [];

        foreach (OfficeWasteOperationCategories::ids() as $id) {
            $block = $categoriesIn[$id] ?? null;
            if (!\is_array($block)) {
                continue;
            }
            $recKg = (float) ($block['recyclingKg'] ?? 0);
            $landKg = (float) ($block['landfillKg'] ?? 0);
            [$recyclingCode, $landfillCode] = self::officeMaterialCodesForCategory($id);

            $recImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                $recyclingCode,
                $recKg,
                $study,
                $totalsByImpactCategoryCode,
            );
            $landImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                $landfillCode,
                $landKg,
                $study,
                $totalsByImpactCategoryCode,
            );

            $recyclingHeadlineSum += $recImpact;
            $landfillHeadlineSum += $landImpact;
            $perCategory[$id] = [
                'recyclingImpactKg' => $recImpact,
                'landfillImpactKg' => $landImpact,
            ];
        }

        if ($totalsByImpactCategoryCode === []) {
            return null;
        }

        $grandTotal = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        return [
            'ok' => true,
            'totalEmissions' => $grandTotal,
            'payload' => [
                'form' => 'waste_management',
                'studyReferenceYear' => $studyYear,
                'recyclingTotalKg' => $recyclingHeadlineSum,
                'landfillTotalKg' => $landfillHeadlineSum,
                'grandTotalKg' => $grandTotal,
                'perCategory' => $perCategory,
            ],
        ];
    }

    /**
     * @param array{categories: array<string, array{recyclingKg: float, landfillKg: float}>} $data
     *
     * @return array{ok: true, totalEmissions: float|null, payload: array<string, mixed>}|null
     */
    public function divingWasteResponse(Study $study, array $data): ?array
    {
        $categoriesIn = $data['categories'] ?? null;
        if (!\is_array($categoriesIn)) {
            return null;
        }

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];
        $recyclingHeadlineSum = 0.0;
        $landfillHeadlineSum = 0.0;
        /** @var array<string, array{recyclingImpactKg: float, landfillImpactKg: float}> $perCategory */
        $perCategory = [];

        foreach (DivingWasteOperationCategories::ids() as $id) {
            $block = $categoriesIn[$id] ?? null;
            if (!\is_array($block)) {
                continue;
            }
            $recKg = (float) ($block['recyclingKg'] ?? 0);
            $landKg = (float) ($block['landfillKg'] ?? 0);
            [$recyclingCode, $landfillCode] = self::divingMaterialCodesForCategory($id);

            $recImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                $recyclingCode,
                $recKg,
                $study,
                $totalsByImpactCategoryCode,
            );
            $landImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                $landfillCode,
                $landKg,
                $study,
                $totalsByImpactCategoryCode,
            );

            $recyclingHeadlineSum += $recImpact;
            $landfillHeadlineSum += $landImpact;
            $perCategory[$id] = [
                'recyclingImpactKg' => $recImpact,
                'landfillImpactKg' => $landImpact,
            ];
        }

        if ($totalsByImpactCategoryCode === []) {
            return null;
        }

        $grandTotal = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        return [
            'ok' => true,
            'totalEmissions' => $grandTotal,
            'payload' => [
                'form' => 'diving_waste_management',
                'studyReferenceYear' => $studyYear,
                'recyclingTotalKg' => $recyclingHeadlineSum,
                'landfillTotalKg' => $landfillHeadlineSum,
                'grandTotalKg' => $grandTotal,
                'perCategory' => $perCategory,
            ],
        ];
    }

    private function materialPeriodFormKey(string $formCode): ?string
    {
        if (ProductPeriodFormCodes::isProductPeriod($formCode)) {
            return 'product_period';
        }
        if (TourPeriodFormCodes::isTourPeriod($formCode)) {
            return 'tour_period';
        }
        if (GeneralEquipmentPeriodFormCodes::isGeneralEquipmentPeriod($formCode)) {
            return 'general_equipment_period';
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function officeMaterialCodesForCategory(string $id): array
    {
        return match ($id) {
            'plastic' => ['WASTE_OFFICE_PLASTIC_RECYCLING', 'WASTE_OFFICE_PLASTIC_LANDFILL'],
            'metal' => ['WASTE_OFFICE_METAL_RECYCLING', 'WASTE_OFFICE_METAL_LANDFILL'],
            'paper' => ['WASTE_OFFICE_PAPER_RECYCLING', 'WASTE_OFFICE_PAPER_LANDFILL'],
            'glass' => ['WASTE_OFFICE_GLASS_RECYCLING', 'WASTE_OFFICE_GLASS_LANDFILL'],
            'organic' => ['WASTE_OFFICE_ORGANIC_RECYCLING', 'WASTE_OFFICE_ORGANIC_LANDFILL'],
            'dangerous-products' => ['WASTE_OFFICE_DANGEROUS_RECYCLING', 'WASTE_OFFICE_DANGEROUS_LANDFILL'],
            'electronic-devices' => ['WASTE_OFFICE_ELECTRONIC_RECYCLING', 'WASTE_OFFICE_ELECTRONIC_LANDFILL'],
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function divingMaterialCodesForCategory(string $id): array
    {
        return match ($id) {
            'suits' => ['WASTE_DIVING_SUITS_RECYCLING', 'WASTE_DIVING_SUITS_LANDFILL'],
            'tools' => ['WASTE_DIVING_TOOLS_RECYCLING', 'WASTE_DIVING_TOOLS_LANDFILL'],
            'bcds' => ['WASTE_DIVING_BCDS_RECYCLING', 'WASTE_DIVING_BCDS_LANDFILL'],
            'regulators' => ['WASTE_DIVING_REGULATORS_RECYCLING', 'WASTE_DIVING_REGULATORS_LANDFILL'],
            'aluminium-tanks' => ['WASTE_DIVING_ALUMINIUM_TANKS_RECYCLING', 'WASTE_DIVING_ALUMINIUM_TANKS_LANDFILL'],
            'steel-tanks' => ['WASTE_DIVING_STEEL_TANKS_RECYCLING', 'WASTE_DIVING_STEEL_TANKS_LANDFILL'],
        };
    }
}
