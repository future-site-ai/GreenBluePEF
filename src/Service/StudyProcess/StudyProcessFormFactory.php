<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\FormSubmission;
use App\Entity\ServiceQuestion;
use App\Entity\Study;
use App\Repository\FormSubmissionRepository;
use App\Service\StudyProcess\FormSubmissionImpactTotalsWriter;
use App\Service\StudyProcess\Travel\TravelLegFormCodes;
use App\Service\StudyProcess\Travel\TravelLegOtherFormsParticipantSum;
use App\Service\StudyProcess\Travel\TravelLegPayload;
use App\Service\StudyProcess\Waste\OfficeWasteOperationCategories;
use App\Service\StudyProcess\Waste\WasteManagementFormCodes;
use App\Service\StudyProcess\Waste\WasteManagementPayload;
use App\Service\StudyProcess\Waste\WasteWaterManagementFormCodes;
use App\Service\StudyProcess\Waste\WasteWaterManagementPayload;
use App\Service\StudyProcess\Consumption\ConsumptionEnergyFormCodes;
use App\Service\StudyProcess\Consumption\ConsumptionEnergyPayload;
use App\Service\StudyProcess\Consumption\ConsumptionWaterFormCodes;
use App\Service\StudyProcess\Consumption\ConsumptionWaterPayload;
use App\Service\StudyProcess\BoatTrip\BoatTripsFormCodes;
use App\Service\StudyProcess\BoatTrip\BoatTripsPayload;
use App\Service\StudyProcess\Diving\DivingCompressorOptions;
use App\Service\StudyProcess\Diving\DivingEquipmentGearPayload;
use App\Service\StudyProcess\Diving\DivingEquipmentMaterialLists;
use App\Service\StudyProcess\Diving\DivingFormCodes;
use App\Service\StudyProcess\Diving\DivingTankFillingPayload;
use App\Service\StudyProcess\Diving\DivingWasteManagementPayload;
use App\Service\StudyProcess\Diving\DivingWasteOperationCategories;
use App\Service\StudyProcess\Equipment\GeneralEquipmentPeriodFormCodes;
use App\Service\StudyProcess\Equipment\GeneralEquipmentPeriodPayload;
use App\Service\StudyProcess\Product\ProductPeriodFormCodes;
use App\Service\StudyProcess\Product\ProductPeriodPayload;
use App\Service\StudyProcess\Tour\TourPeriodFormCodes;
use App\Service\StudyProcess\Tour\TourPeriodPayload;

/**
 * Maps persisted Form.codes to concrete study-step UIs (templates + context).
 */
final class StudyProcessFormFactory
{
    public function __construct(
        private readonly FormSubmissionRepository $formSubmissionRepository,
        private readonly TravelLegOtherFormsParticipantSum $travelLegOtherFormsParticipantSum,
        private readonly ReadonlyFormImpactPreviewBuilder $readonlyFormImpactPreviewBuilder,
    ) {
    }

    /**
     * @param ServiceQuestion|null $serviceQuestion Required for form UIs that persist per service_question (e.g. travel legs).
     */
    public function create(string $formCode, Study $study, ?ServiceQuestion $serviceQuestion = null): ?StudyProcessFormView
    {
        if (TravelLegFormCodes::isTravelLeg($formCode) && $serviceQuestion !== null) {
            return $this->travelLegsPeriod($study, $formCode, $serviceQuestion);
        }
        if (WasteManagementFormCodes::isWasteManagement($formCode) && $serviceQuestion !== null) {
            return $this->wasteManagementPeriod($study, $formCode, $serviceQuestion);
        }
        if (WasteWaterManagementFormCodes::isWasteWaterManagement($formCode) && $serviceQuestion !== null) {
            return $this->wasteWaterManagementPeriod($study, $formCode, $serviceQuestion);
        }
        if (ConsumptionEnergyFormCodes::isConsumptionEnergy($formCode) && $serviceQuestion !== null) {
            return $this->consumptionEnergyPeriod($study, $formCode, $serviceQuestion);
        }
        if (ConsumptionWaterFormCodes::isConsumptionWater($formCode) && $serviceQuestion !== null) {
            return $this->consumptionWaterPeriod($study, $formCode, $serviceQuestion);
        }
        if (BoatTripsFormCodes::isBoatTripsPeriod($formCode) && $serviceQuestion !== null) {
            return $this->boatTripsPeriod($study, $formCode, $serviceQuestion);
        }
        if (DivingFormCodes::isWasteManagementPeriod($formCode) && $serviceQuestion !== null) {
            return $this->divingWasteManagementPeriod($study, $formCode, $serviceQuestion);
        }
        if (DivingFormCodes::isTankFillingPeriod($formCode) && $serviceQuestion !== null) {
            return $this->divingTankFillingPeriod($study, $formCode, $serviceQuestion);
        }
        if (DivingFormCodes::isEquipmentGearPeriod($formCode) && $serviceQuestion !== null) {
            return $this->divingEquipmentGearPeriod($study, $formCode, $serviceQuestion);
        }
        if (TourPeriodFormCodes::isTourPeriod($formCode) && $serviceQuestion !== null) {
            return $this->tourPeriod($study, $formCode, $serviceQuestion);
        }
        if (ProductPeriodFormCodes::isProductPeriod($formCode) && $serviceQuestion !== null) {
            return $this->productPeriod($study, $formCode, $serviceQuestion);
        }
        if (GeneralEquipmentPeriodFormCodes::isGeneralEquipmentPeriod($formCode) && $serviceQuestion !== null) {
            return $this->generalEquipmentPeriod($study, $formCode, $serviceQuestion);
        }

        return null;
    }

    private function travelLegsPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        $instanceId = 'sdp_' . bin2hex(random_bytes(4));
        $center = $this->resolveStudyRegionCenter($study);
        $initialRows = $this->loadInitialRows($study, $serviceQuestion);

        $studyUnitMax = (float) ($study->getUnitNumber() ?? 0.0);
        $totalUsedSaved = $this->travelLegOtherFormsParticipantSum->sumForAllTravelLegForms($study);
        $sharedRemaining = max(0.0, $studyUnitMax - $totalUsedSaved);

        $readonlySaveResponse = $this->safeReadonlyPreview(function () use ($study, $formCode, $initialRows) {
            if ($initialRows === []) {
                return null;
            }

            return $this->readonlyFormImpactPreviewBuilder->travelLegsResponse($study, $formCode, $initialRows);
        });

        return new StudyProcessFormView(
            'user/study/forms/_domestic_participants_period.html.twig',
            [
                'instanceId' => $instanceId,
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'studyUnitMax' => $studyUnitMax,
                'sharedRemaining' => $sharedRemaining,
                'isNonDomestic' => $formCode === TravelLegFormCodes::NON_DOMESTIC,
                'centerLatitude' => $center['lat'],
                'centerLongitude' => $center['lng'],
                'centerLabel' => $center['label'],
                'initialRows' => $initialRows,
                'readonlySaveResponse' => $readonlySaveResponse,
            ],
        );
    }

    private function wasteManagementPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        $initialData = $this->loadWasteOfficeInitialData($study, $serviceQuestion);
        $readonlySaveResponse = $this->safeReadonlyPreview(function () use ($study, $initialData) {
            if ($initialData === []) {
                return null;
            }

            return $this->readonlyFormImpactPreviewBuilder->officeWasteResponse($study, $initialData);
        });

        return new StudyProcessFormView(
            'user/study/forms/_waste_management_per_period.html.twig',
            [
                'instanceId' => 'swm_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $initialData,
                'equipmentCategories' => OfficeWasteOperationCategories::all(),
                'readonlySaveResponse' => $readonlySaveResponse,
            ],
        );
    }

    private function wasteWaterManagementPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        return new StudyProcessFormView(
            'user/study/forms/_waste_water_management_per_period.html.twig',
            [
                'instanceId' => 'sww_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $this->loadWasteWaterInitialData($study, $serviceQuestion),
            ],
        );
    }

    private function consumptionEnergyPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        return new StudyProcessFormView(
            'user/study/forms/_consumption_energy_period.html.twig',
            [
                'instanceId' => 'sce_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $this->loadConsumptionEnergyInitialData($study, $serviceQuestion),
            ],
        );
    }

    private function consumptionWaterPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        return new StudyProcessFormView(
            'user/study/forms/_consumption_water_period.html.twig',
            [
                'instanceId' => 'scw_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $this->loadConsumptionWaterInitialData($study, $serviceQuestion),
            ],
        );
    }

    private function boatTripsPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        return new StudyProcessFormView(
            'user/study/forms/_boat_trips_period.html.twig',
            [
                'instanceId' => 'sbt_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $this->loadBoatTripsInitialData($study, $serviceQuestion),
            ],
        );
    }

    private function divingWasteManagementPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        $initialData = $this->loadDivingWasteInitialData($study, $serviceQuestion);
        $readonlySaveResponse = $this->safeReadonlyPreview(function () use ($study, $initialData) {
            if ($initialData === []) {
                return null;
            }

            return $this->readonlyFormImpactPreviewBuilder->divingWasteResponse($study, $initialData);
        });

        return new StudyProcessFormView(
            'user/study/forms/_diving_waste_management_period.html.twig',
            [
                'instanceId' => 'sdw_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $initialData,
                'equipmentCategories' => DivingWasteOperationCategories::all(),
                'readonlySaveResponse' => $readonlySaveResponse,
            ],
        );
    }

    private function divingTankFillingPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        return new StudyProcessFormView(
            'user/study/forms/_diving_tank_filling_period.html.twig',
            [
                'instanceId' => 'sdf_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $this->loadDivingTankFillingInitialData($study, $serviceQuestion),
                'compressorOptions' => DivingCompressorOptions::all(),
            ],
        );
    }

    private function divingEquipmentGearPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        return new StudyProcessFormView(
            'user/study/forms/_diving_equipment_gear_period.html.twig',
            [
                'instanceId' => 'sde_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'initialData' => $this->loadDivingEquipmentGearInitialData($study, $serviceQuestion),
                'suitsMaterials' => DivingEquipmentMaterialLists::suits(),
                'finsMaterials' => DivingEquipmentMaterialLists::fins(),
                'toolsMaterials' => DivingEquipmentMaterialLists::tools(),
                'tanksMaterials' => DivingEquipmentMaterialLists::tanks(),
            ],
        );
    }

    private function tourPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        /** @var list<array{id: int, name: string}> $tourMaterials */
        $tourMaterials = [];
        foreach ($serviceQuestion->getMaterials() as $material) {
            $id = $material->getId();
            if ($id === null) {
                continue;
            }
            $tourMaterials[] = [
                'id' => $id,
                'name' => (string) ($material->getName() ?? ''),
                'photo' => $material->getPhoto() ?: null,
            ];
        }
        usort($tourMaterials, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $unit = $study->getUnitNumber();
        $defaultQty = ($unit !== null && $unit > 0) ? $unit : 1.0;

        $initialData = $this->loadTourPeriodInitialData($study, $serviceQuestion);
        $readonlySaveResponse = $this->safeReadonlyPreview(fn () => $this->readonlyFormImpactPreviewBuilder->materialPeriodResponse($study, $formCode, $initialData));

        return new StudyProcessFormView(
            'user/study/forms/_tour_period.html.twig',
            [
                'instanceId' => 'stp_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'tourMaterials' => $tourMaterials,
                'defaultQty' => $defaultQty,
                'initialData' => $initialData,
                'readonlySaveResponse' => $readonlySaveResponse,
            ],
        );
    }

    private function productPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        /** @var list<array{id: int, name: string}> $productMaterials */
        $productMaterials = [];
        foreach ($serviceQuestion->getMaterials() as $material) {
            $id = $material->getId();
            if ($id === null) {
                continue;
            }
            $productMaterials[] = [
                'id' => $id,
                'name' => (string) ($material->getName() ?? ''),
                'photo' => $material->getPhoto() ?: null,
            ];
        }
        usort($productMaterials, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $unit = $study->getUnitNumber();
        $defaultQty = ($unit !== null && $unit > 0) ? $unit : 1.0;

        $initialData = $this->loadProductPeriodInitialData($study, $serviceQuestion);
        $readonlySaveResponse = $this->safeReadonlyPreview(fn () => $this->readonlyFormImpactPreviewBuilder->materialPeriodResponse($study, $formCode, $initialData));

        return new StudyProcessFormView(
            'user/study/forms/_product_period.html.twig',
            [
                'instanceId' => 'spp_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'productMaterials' => $productMaterials,
                'defaultQty' => $defaultQty,
                'initialData' => $initialData,
                'readonlySaveResponse' => $readonlySaveResponse,
            ],
        );
    }

    private function generalEquipmentPeriod(Study $study, string $formCode, ServiceQuestion $serviceQuestion): StudyProcessFormView
    {
        /** @var list<array{id: int, name: string}> $equipmentMaterials */
        $equipmentMaterials = [];
        foreach ($serviceQuestion->getMaterials() as $material) {
            $id = $material->getId();
            if ($id === null) {
                continue;
            }
            $equipmentMaterials[] = [
                'id' => $id,
                'name' => (string) ($material->getName() ?? ''),
                'photo' => $material->getPhoto() ?: null,
            ];
        }
        usort($equipmentMaterials, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $unit = $study->getUnitNumber();
        $defaultQty = ($unit !== null && $unit > 0) ? $unit : 1.0;

        $initialData = $this->loadGeneralEquipmentPeriodInitialData($study, $serviceQuestion);
        $readonlySaveResponse = $this->safeReadonlyPreview(fn () => $this->readonlyFormImpactPreviewBuilder->materialPeriodResponse($study, $formCode, $initialData));

        return new StudyProcessFormView(
            'user/study/forms/_general_equipment_period.html.twig',
            [
                'instanceId' => 'sge_' . bin2hex(random_bytes(4)),
                'formCode' => $formCode,
                'studyId' => $study->getId(),
                'serviceQuestionId' => $serviceQuestion->getId(),
                'equipmentMaterials' => $equipmentMaterials,
                'defaultQty' => $defaultQty,
                'initialData' => $initialData,
                'readonlySaveResponse' => $readonlySaveResponse,
            ],
        );
    }

    /**
     * @template T of mixed
     *
     * @param callable(): (T|null) $callback
     *
     * @return T|null
     */
    private function safeReadonlyPreview(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadInitialRows(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if (!TravelLegPayload::matchesStoredLegsField($answer->getFieldCode())) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            return \is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadTourPeriodInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        $decoded = [];
        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== TourPeriodPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                break;
            }
            try {
                $parsed = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }
            if (!\is_array($parsed)) {
                return [];
            }
            $decoded = $parsed;
            break;
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, $decoded);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadProductPeriodInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        $decoded = [];
        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== ProductPeriodPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                break;
            }
            try {
                $parsed = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }
            if (!\is_array($parsed)) {
                return [];
            }
            $decoded = $parsed;
            break;
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, $decoded);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadGeneralEquipmentPeriodInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        $decoded = [];
        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== GeneralEquipmentPeriodPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                break;
            }
            try {
                $parsed = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }
            if (!\is_array($parsed)) {
                return [];
            }
            $decoded = $parsed;
            break;
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, $decoded);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadWasteOfficeInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== WasteManagementPayload::FIELD_ROWS_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            if (!\is_array($decoded)) {
                return [];
            }

            if (isset($decoded['categories']) && \is_array($decoded['categories'])) {
                $categories = [];
                foreach (OfficeWasteOperationCategories::ids() as $id) {
                    $block = $decoded['categories'][$id] ?? null;
                    $categories[$id] = [
                        'recyclingKg' => (float) (\is_array($block) ? ($block['recyclingKg'] ?? 0) : 0),
                        'landfillKg' => (float) (\is_array($block) ? ($block['landfillKg'] ?? 0) : 0),
                    ];
                }

                return $this->mergeHeadlineImpactKgFromSubmission($submission, ['categories' => $categories]);
            }

            if ($decoded !== [] && array_is_list($decoded)) {
                $fromRows = [];
                foreach ($decoded as $row) {
                    if (!\is_array($row) || !isset($row['material'])) {
                        continue;
                    }
                    $id = (string) $row['material'];
                    if (!OfficeWasteOperationCategories::isAllowedId($id)) {
                        continue;
                    }
                    $fromRows[$id] = [
                        'recyclingKg' => (float) ($row['recyclingAmount'] ?? 0),
                        'landfillKg' => (float) ($row['landfillAmount'] ?? 0),
                    ];
                }
                if ($fromRows === []) {
                    return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
                }
                $categories = [];
                foreach (OfficeWasteOperationCategories::ids() as $id) {
                    $categories[$id] = $fromRows[$id] ?? ['recyclingKg' => 0.0, 'landfillKg' => 0.0];
                }

                return $this->mergeHeadlineImpactKgFromSubmission($submission, ['categories' => $categories]);
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadWasteWaterInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== WasteWaterManagementPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            if (!\is_array($decoded)) {
                return [];
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, LegacyFormSubmissionJson::wasteWater($decoded));
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadConsumptionEnergyInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== ConsumptionEnergyPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            if (!\is_array($decoded)) {
                return [];
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, LegacyFormSubmissionJson::consumptionEnergy($decoded));
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadConsumptionWaterInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== ConsumptionWaterPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            if (!\is_array($decoded)) {
                return [];
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, LegacyFormSubmissionJson::consumptionWater($decoded));
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadBoatTripsInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== BoatTripsPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, \is_array($decoded) ? $decoded : []);
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadDivingWasteInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== DivingWasteManagementPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            if (!\is_array($decoded) || !isset($decoded['categories']) || !\is_array($decoded['categories'])) {
                return [];
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, $decoded);
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadDivingTankFillingInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        $decoded = [];
        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== DivingTankFillingPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                break;
            }
            try {
                $parsed = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }
            if (!\is_array($parsed)) {
                return [];
            }
            $decoded = $parsed;
            break;
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, $decoded);
    }

    /**
     * @param array<string, mixed> $decoded
     *
     * @return array<string, mixed>
     */
    private function mergeHeadlineImpactKgFromSubmission(FormSubmission $submission, array $decoded): array
    {
        /** @var array<string, float> $totalsByCode */
        $totalsByCode = [];
        foreach ($submission->getFormSubmissionImpactTotals() as $row) {
            $cat = $row->getImpactCategory();
            if ($cat === null || $cat->getCode() === null) {
                continue;
            }
            $code = $cat->getCode();
            $totalsByCode[$code] = ($totalsByCode[$code] ?? 0.0) + ($row->getTotalValue() ?? 0.0);
        }
        if ($totalsByCode !== []) {
            $decoded['impactKg'] = $totalsByCode[FormSubmissionImpactTotalsWriter::DEFAULT_IMPACT_CATEGORY_CODE]
                ?? array_sum($totalsByCode);
        }

        return $decoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadDivingEquipmentGearInitialData(Study $study, ServiceQuestion $serviceQuestion): array
    {
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);
        if ($submission === null || $submission->getDeletedAt() !== null) {
            return [];
        }

        foreach ($submission->getFormSubmissionAnswers() as $answer) {
            if ($answer->getFieldCode() !== DivingEquipmentGearPayload::FIELD_DATA_JSON) {
                continue;
            }
            $raw = $answer->getValue();
            if ($raw === null || $raw === '') {
                return [];
            }
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return [];
            }

            return $this->mergeHeadlineImpactKgFromSubmission($submission, \is_array($decoded) ? $decoded : []);
        }

        return $this->mergeHeadlineImpactKgFromSubmission($submission, []);
    }

    /**
     * Reference point for distances: region city (if set), else region country — same idea as travelling template.
     *
     * @return array{lat: float, lng: float, label: string|null}
     */
    private function resolveStudyRegionCenter(Study $study): array
    {
        $fallback = ['lat' => 42.5, 'lng' => 12.5, 'label' => null];
        $region = $study->getRegion();
        if ($region === null) {
            return $fallback;
        }

        $city = $region->getCity();
        if ($city !== null) {
            $lat = $city->getLatitude();
            $lng = $city->getLongitude();
            if (($lat !== null && $lat !== '') && ($lng !== null && $lng !== '')) {
                return [
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'label' => $city->getCity(),
                ];
            }
        }

        $country = $region->getCountry();
        if ($country !== null) {
            $lat = $country->getLatitude();
            $lng = $country->getLongitude();
            if (($lat !== null && $lat !== '') && ($lng !== null && $lng !== '')) {
                return [
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'label' => $country->getName(),
                ];
            }
        }

        return $fallback;
    }
}
