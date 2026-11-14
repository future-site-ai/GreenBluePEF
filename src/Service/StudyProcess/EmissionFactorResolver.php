<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\Country;
use App\Entity\Dataset;
use App\Entity\EmissionFactor;
use App\Entity\Study;
use App\Repository\DatasetRepository;
use App\Repository\EmissionFactorRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Finds the emission factor for a material code in the active dataset.
 *
 * Lookup order: the study country's own factor, then the generic factor (no country).
 * For each, the newest year <= study reference year wins; if all are newer, the oldest is used.
 */
final class EmissionFactorResolver
{
    private ?Dataset $dataset = null;

    public function __construct(
        private readonly EmissionFactorRepository $emissionFactorRepository,
        private readonly DatasetRepository $datasetRepository,
        #[Autowire('%env(EMISSION_DATASET_CODE)%')]
        private readonly string $datasetCode,
    ) {
    }

    public function getDataset(): Dataset
    {
        if ($this->dataset !== null) {
            return $this->dataset;
        }

        $dataset = $this->datasetRepository->findOneBy(['code' => $this->datasetCode]);
        if ($dataset === null) {
            throw new \RuntimeException(sprintf(
                'Emission factor dataset "%s" not found. Import one with: php bin/console app:factors:import',
                $this->datasetCode,
            ));
        }

        return $this->dataset = $dataset;
    }

    public function resolveStudyReferenceYear(Study $study): int
    {
        $date = $study->getEndDate() ?? $study->getStartDate();

        return (int) ($date ?? new \DateTimeImmutable())->format('Y');
    }

    public function resolveCountry(Study $study): ?Country
    {
        return $study->getRegion()?->getCountry();
    }

    public function findEmissionFactor(string $materialCode, Study $study): ?EmissionFactor
    {
        return $this->findForCountryOrGeneric(
            $materialCode,
            $this->resolveCountry($study),
            $this->resolveStudyReferenceYear($study),
        );
    }

    public function findForCountryOrGeneric(string $materialCode, ?Country $country, int $year): ?EmissionFactor
    {
        $dataset = $this->getDataset();
        if ($country !== null) {
            $ef = $this->emissionFactorRepository->findLatestForMaterialCodeDatasetCountryBeforeOrEqualYear(
                $materialCode,
                $dataset,
                $country,
                $year,
            );
            if ($ef !== null) {
                return $ef;
            }
        }

        return $this->emissionFactorRepository->findLatestForMaterialCodeDatasetCountryBeforeOrEqualYear(
            $materialCode,
            $dataset,
            null,
            $year,
        );
    }

    public function requireEmissionFactor(string $materialCode, Study $study): EmissionFactor
    {
        $ef = $this->findEmissionFactor($materialCode, $study);
        if ($ef === null) {
            throw new \RuntimeException(sprintf(
                'No emission factor for material "%s" in dataset "%s" (country or generic).',
                $materialCode,
                $this->datasetCode,
            ));
        }

        return $ef;
    }

    /**
     * Adds factor values x $amount into the totals per impact category.
     *
     * @param array<string, float> $totalsByImpactCategoryCode
     *
     * @return float Headline kg CO2e for this chunk only
     */
    public function accumulateAmountForMaterial(
        string $materialCode,
        float $amount,
        Study $study,
        array &$totalsByImpactCategoryCode,
    ): float {
        if ($amount <= 0.0) {
            return 0.0;
        }

        $chunkByCategory = self::multiply($this->requireEmissionFactor($materialCode, $study), $amount);
        foreach ($chunkByCategory as $code => $delta) {
            $totalsByImpactCategoryCode[$code] = ($totalsByImpactCategoryCode[$code] ?? 0.0) + $delta;
        }

        return $this->headlineFromCategoryChunk($chunkByCategory);
    }

    /**
     * @return array<string, float> amount x value, per impact category code
     */
    public static function multiply(EmissionFactor $ef, float $amount): array
    {
        $out = [];
        foreach ($ef->getEmissionFactorValues() as $efv) {
            $code = $efv->getImpactCategory()?->getCode();
            $value = $efv->getValue();
            if ($code === null || $value === null) {
                continue;
            }
            $out[(string) $code] = ($out[(string) $code] ?? 0.0) + $amount * $value;
        }

        return $out;
    }

    /**
     * @param array<string, float> $byCategory
     */
    public function headlineFromCategoryChunk(array $byCategory): float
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
    public function headlineTotalFromTotals(array $totalsByImpactCategoryCode): float
    {
        return $this->headlineFromCategoryChunk($totalsByImpactCategoryCode);
    }
}
