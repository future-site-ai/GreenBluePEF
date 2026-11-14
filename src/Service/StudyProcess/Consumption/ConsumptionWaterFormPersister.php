<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Consumption;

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

final class ConsumptionWaterFormPersister
{
    /** Client `waterSource` → open-factor material code (kgCO₂eq/m³). */
    private const SOURCE_TO_VOLUME_MATERIAL = [
        'rain_harvest' => 'WATER_RAIN_HARVEST',
        'municipal' => 'WATER_MUNICIPAL',
        'desalinated' => 'WATER_DESALINATED',
        'imported_mainland' => 'WATER_IMPORTED_MAINLAND',
    ];

    /** Transport add-on for imported mainland (kgCO₂eq/km). */
    private const IMPORTED_TRANSPORT_MATERIAL = 'WATER_IMPORTED_TRANSPORT';

    /** @var array<string, int> 1 = distance add-on applies */
    private const WATER_SOURCE_IMPORTED = [
        'rain_harvest' => 0,
        'municipal' => 0,
        'desalinated' => 0,
        'imported_mainland' => 1,
    ];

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
        if (!ConsumptionWaterFormCodes::isConsumptionWater($formCode)) {
            throw new BadRequestHttpException('Unsupported consumption water form code.');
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
        $this->answerJsonUpserter->upsert($submission, ConsumptionWaterPayload::FIELD_DATA_JSON, $json);

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];

        $volumeMaterial = self::SOURCE_TO_VOLUME_MATERIAL[$data['waterSource']];
        $this->emissionFactorResolver->accumulateAmountForMaterial(
            $volumeMaterial,
            $data['waterM3'],
            $study,
            $totalsByImpactCategoryCode,
        );

        if (self::WATER_SOURCE_IMPORTED[$data['waterSource']] === 1) {
            $this->emissionFactorResolver->accumulateAmountForMaterial(
                self::IMPORTED_TRANSPORT_MATERIAL,
                $data['distanceKm'],
                $study,
                $totalsByImpactCategoryCode,
            );
        }

        $totalEmissions = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);
        $imported = self::WATER_SOURCE_IMPORTED[$data['waterSource']];

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult($totalEmissions, [
            'form' => 'consumption_water',
            'studyReferenceYear' => $studyYear,
            'volumeMaterialCode' => $volumeMaterial,
            'transportMaterialCode' => $imported === 1 ? self::IMPORTED_TRANSPORT_MATERIAL : null,
            'waterSource' => $data['waterSource'],
            'waterM3' => $data['waterM3'],
            'distanceKm' => $data['distanceKm'],
            'imported' => $imported,
            'impactKg' => $totalEmissions,
            'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{waterSource: string, waterM3: float, distanceKm: float}
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $source = isset($row['waterSource']) ? trim((string) $row['waterSource']) : '';
        if ($source === '' || !isset(self::SOURCE_TO_VOLUME_MATERIAL[$source])) {
            throw new BadRequestHttpException('Invalid water source.');
        }

        $waterM3 = isset($row['waterM3']) ? (float) $row['waterM3'] : 0.0;
        $distanceKm = isset($row['distanceKm']) ? (float) $row['distanceKm'] : 0.0;

        if ($waterM3 < 0) {
            throw new BadRequestHttpException('Water consumption must be >= 0.');
        }
        if ($distanceKm < 0) {
            throw new BadRequestHttpException('Distance must be >= 0.');
        }

        if (self::WATER_SOURCE_IMPORTED[$source] === 0) {
            $distanceKm = 0.0;
        }

        return [
            'waterSource' => $source,
            'waterM3' => $waterM3,
            'distanceKm' => $distanceKm,
        ];
    }
}
