<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Travel;

use App\Entity\Study;
use App\Service\StudyProcess\EmissionFactorResolver;
use App\Service\StudyProcess\FormSubmissionImpactTotalsWriter;

/**
 * Computes travel-leg emissions (same rules as {@see TravelLegFormPersister}) for API responses and read-only UI preview.
 */
final class TravelLegImpactCalculator
{
    public function __construct(
        private readonly EmissionFactorResolver $emissionFactorResolver,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows Same shape as persisted JSON (vehicle, participants, distanceKm, …).
     *
     * @return array{
     *   totalEmissions: float,
     *   studyReferenceYear: int,
     *   totalsByImpactCategoryCode: array<string, float>,
     *   legs: list<array<string, mixed>>
     * }
     */
    public function compute(Study $study, string $formCode, array $rows): array
    {
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];
        $breakdown = [];

        foreach ($rows as $idx => $row) {
            if (!\is_array($row)) {
                continue;
            }
            $participants = isset($row['participants']) ? (float) $row['participants'] : 0.0;
            $distanceKm = isset($row['distanceKm']) ? (float) $row['distanceKm'] : 0.0;
            $vehicle = isset($row['vehicle']) ? (string) $row['vehicle'] : 'car';
            $materialCode = self::materialCodeForVehicleAndForm($vehicle, $formCode);

            $legByCategory = [];

            if ($participants > 0.0 && $distanceKm > 0.0) {
                $legByCategory = EmissionFactorResolver::multiply(
                    $this->emissionFactorResolver->requireEmissionFactor($materialCode, $study),
                    $participants * $distanceKm,
                );
                foreach ($legByCategory as $code => $delta) {
                    $totalsByImpactCategoryCode[$code] = ($totalsByImpactCategoryCode[$code] ?? 0.0) + $delta;
                }
            }

            $co2 = FormSubmissionImpactTotalsWriter::DEFAULT_IMPACT_CATEGORY_CODE;
            $legDisplayKg = isset($legByCategory[$co2])
                ? $legByCategory[$co2]
                : array_sum($legByCategory);

            $breakdown[] = [
                'index' => $idx,
                'vehicle' => $vehicle,
                'materialCode' => $materialCode,
                'participants' => $participants,
                'distanceKm' => $distanceKm,
                'emissionsKgByImpactCategory' => $legByCategory,
                'emissionsKg' => $legDisplayKg,
            ];
        }

        $totalEmissions = $this->headlineTotalKgFromCategoryTotals($totalsByImpactCategoryCode);

        return [
            'totalEmissions' => $totalEmissions,
            'studyReferenceYear' => $studyYear,
            'totalsByImpactCategoryCode' => $totalsByImpactCategoryCode,
            'legs' => $breakdown,
        ];
    }

    private static function materialCodeForVehicleAndForm(string $vehicle, string $formCode): string
    {
        return match ($vehicle) {
            'bus' => 'TRAVEL_BUS',
            'boat' => 'TRAVEL_BOAT',
            'train' => 'TRAVEL_TRAIN',
            'plane' => $formCode === TravelLegFormCodes::DOMESTIC
                ? 'TRAVEL_FLIGHT_NATIONAL'
                : 'TRAVEL_FLIGHT_INTERNATIONAL',
            default => 'TRAVEL_CAR',
        };
    }

    /**
     * @param array<string, float> $totalsByImpactCategoryCode
     */
    private function headlineTotalKgFromCategoryTotals(array $totalsByImpactCategoryCode): float
    {
        return $totalsByImpactCategoryCode === [] ? 0.0 : (
            $totalsByImpactCategoryCode[FormSubmissionImpactTotalsWriter::DEFAULT_IMPACT_CATEGORY_CODE]
            ?? array_sum($totalsByImpactCategoryCode)
        );
    }
}
