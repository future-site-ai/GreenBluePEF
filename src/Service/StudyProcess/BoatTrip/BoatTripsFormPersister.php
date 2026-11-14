<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\BoatTrip;

use App\Entity\FormSubmission;
use App\Entity\Study;
use App\Repository\FormSubmissionRepository;
use App\Service\StudyProcess\EmissionFactorResolver;
use App\Service\StudyProcess\FormSubmissionAnswerJsonUpserter;
use App\Service\StudyProcess\FormSubmissionImpactTotalsWriter;
use App\Service\StudyProcess\StudyProcessFormPersistResult;
use App\Service\StudyProcess\StudyProcessServiceQuestionResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Boat / diving-style fuel use: impact = workingDays × litersPerTrip × tripsPerDay × factor (per fuel).
 * Factors (kgCO2eq/L, FUEL_* material codes) come from {@see EmissionFactorResolver}.
 */
final class BoatTripsFormPersister
{
    private const MATERIAL_DIESEL = 'FUEL_DIESEL';

    private const MATERIAL_GASOLINE = 'FUEL_GASOLINE';

    private const MATERIAL_BIODIESEL = 'FUEL_BIODIESEL';

    private const MATERIAL_LPG = 'FUEL_LPG';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormSubmissionRepository $formSubmissionRepository,
        private readonly StudyProcessServiceQuestionResolver $serviceQuestionResolver,
        private readonly FormSubmissionAnswerJsonUpserter $answerJsonUpserter,
        private readonly FormSubmissionImpactTotalsWriter $impactTotalsWriter,
        private readonly EmissionFactorResolver $emissionFactorResolver,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function persist(Study $study, int $serviceQuestionId, string $formCode, array $rows): StudyProcessFormPersistResult
    {
        $serviceQuestion = $this->serviceQuestionResolver->resolve($study, $serviceQuestionId, $formCode);
        if (!BoatTripsFormCodes::isBoatTripsPeriod($formCode)) {
            throw new BadRequestHttpException('Unsupported boat-trips form code.');
        }

        $data = $this->normalizeData($rows);

        $now = new \DateTime();
        $submission = $this->formSubmissionRepository->findOneBy([
            'study' => $study,
            'serviceQuestion' => $serviceQuestion,
        ]);

        if ($submission === null) {
            $submission = new FormSubmission();
            $submission->setStudy($study);
            $submission->setServiceQuestion($serviceQuestion);
            $submission->setCreatedAt($now);
            $this->em->persist($submission);
        }

        if ($submission->getDeletedAt() !== null) {
            $submission->setDeletedAt(null);
        }
        $submission->setUpdatedAt($now);

        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $this->answerJsonUpserter->upsert($submission, BoatTripsPayload::FIELD_DATA_JSON, $json);

        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        $d = $data['workingDays'];
        $dieselLiters = $d * $data['dieselQtyPerTrip'] * $data['dieselTripsPerDay'];
        $gasolineLiters = $d * $data['gasolineQtyPerTrip'] * $data['gasolineTripsPerDay'];
        $biodieselLiters = $d * $data['biodieselQtyPerTrip'] * $data['biodieselTripsPerDay'];
        $lpgLiters = $d * $data['lpgQtyPerTrip'] * $data['lpgTripsPerDay'];

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];

        $dieselBreak = $this->accumulateLitersForMaterial(self::MATERIAL_DIESEL, $dieselLiters, $study, $totalsByImpactCategoryCode);
        $gasolineBreak = $this->accumulateLitersForMaterial(self::MATERIAL_GASOLINE, $gasolineLiters, $study, $totalsByImpactCategoryCode);
        $biodieselBreak = $this->accumulateLitersForMaterial(self::MATERIAL_BIODIESEL, $biodieselLiters, $study, $totalsByImpactCategoryCode);
        $lpgBreak = $this->accumulateLitersForMaterial(self::MATERIAL_LPG, $lpgLiters, $study, $totalsByImpactCategoryCode);

        $diesel = $dieselBreak['headlineKg'];
        $gasoline = $gasolineBreak['headlineKg'];
        $biodiesel = $biodieselBreak['headlineKg'];
        $lpg = $lpgBreak['headlineKg'];

        $totalEmissions = $this->headlineTotalKgFromCategoryTotals($totalsByImpactCategoryCode);

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult($totalEmissions, [
            'form' => 'boat_trips',
            'studyReferenceYear' => $studyYear,
            'dieselLiters' => $dieselLiters,
            'gasolineLiters' => $gasolineLiters,
            'biodieselLiters' => $biodieselLiters,
            'lpgLiters' => $lpgLiters,
            'dieselKg' => $diesel,
            'gasolineKg' => $gasoline,
            'biodieselKg' => $biodiesel,
            'lpgKg' => $lpg,
            'dieselEmissionsKgByImpactCategory' => $dieselBreak['byCategory'],
            'gasolineEmissionsKgByImpactCategory' => $gasolineBreak['byCategory'],
            'biodieselEmissionsKgByImpactCategory' => $biodieselBreak['byCategory'],
            'lpgEmissionsKgByImpactCategory' => $lpgBreak['byCategory'],
            'totalImpactKg' => $totalEmissions,
        ]);
    }

    /**
     * @param array<string, float> $totalsByImpactCategoryCode
     *
     * @return array{byCategory: array<string, float>, headlineKg: float}
     */
    private function accumulateLitersForMaterial(
        string $materialCode,
        float $liters,
        Study $study,
        array &$totalsByImpactCategoryCode,
    ): array {
        if ($liters <= 0.0) {
            return ['byCategory' => [], 'headlineKg' => 0.0];
        }

        $byCategory = EmissionFactorResolver::multiply(
            $this->emissionFactorResolver->requireEmissionFactor($materialCode, $study),
            $liters,
        );
        foreach ($byCategory as $code => $delta) {
            $totalsByImpactCategoryCode[$code] = ($totalsByImpactCategoryCode[$code] ?? 0.0) + $delta;
        }

        return [
            'byCategory' => $byCategory,
            'headlineKg' => $this->headlineFromSingleFuelCategories($byCategory),
        ];
    }

    /**
     * @param array<string, float> $byCategory
     */
    private function headlineFromSingleFuelCategories(array $byCategory): float
    {
        if ($byCategory === []) {
            return 0.0;
        }

        return $byCategory[FormSubmissionImpactTotalsWriter::DEFAULT_IMPACT_CATEGORY_CODE]
            ?? array_sum($byCategory);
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

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{
     *   workingDays: float,
     *   dieselQtyPerTrip: float,
     *   dieselTripsPerDay: float,
     *   gasolineQtyPerTrip: float,
     *   gasolineTripsPerDay: float,
     *   biodieselQtyPerTrip: float,
     *   biodieselTripsPerDay: float,
     *   lpgQtyPerTrip: float,
     *   lpgTripsPerDay: float
     * }
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        return [
            'workingDays' => $this->nonNegativeFloat($row['workingDays'] ?? 0.0),
            'dieselQtyPerTrip' => $this->nonNegativeFloat($row['dieselQtyPerTrip'] ?? 0.0),
            'dieselTripsPerDay' => $this->nonNegativeFloat($row['dieselTripsPerDay'] ?? 0.0),
            'gasolineQtyPerTrip' => $this->nonNegativeFloat($row['gasolineQtyPerTrip'] ?? 0.0),
            'gasolineTripsPerDay' => $this->nonNegativeFloat($row['gasolineTripsPerDay'] ?? 0.0),
            'biodieselQtyPerTrip' => $this->nonNegativeFloat($row['biodieselQtyPerTrip'] ?? 0.0),
            'biodieselTripsPerDay' => $this->nonNegativeFloat($row['biodieselTripsPerDay'] ?? 0.0),
            'lpgQtyPerTrip' => $this->nonNegativeFloat($row['lpgQtyPerTrip'] ?? 0.0),
            'lpgTripsPerDay' => $this->nonNegativeFloat($row['lpgTripsPerDay'] ?? 0.0),
        ];
    }

    private function nonNegativeFloat(mixed $value): float
    {
        $v = (float) $value;
        if ($v < 0) {
            throw new BadRequestHttpException('Values must be >= 0.');
        }

        return $v;
    }
}
