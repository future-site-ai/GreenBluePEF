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

final class ConsumptionEnergyFormPersister
{
    /** Client `energySource` → open-factor material codes (kgCO₂eq/kWh). */
    private const SOURCE_TO_MATERIAL = [
        'green' => 'ENERGY_GREEN',
        'grid' => 'ENERGY_GRID',
        'diesel_generator' => 'ENERGY_DIESEL_GENERATOR',
        'biofuel' => 'ENERGY_BIOFUEL',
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
        if (!ConsumptionEnergyFormCodes::isConsumptionEnergy($formCode)) {
            throw new BadRequestHttpException('Unsupported consumption energy form code.');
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
        $this->answerJsonUpserter->upsert($submission, ConsumptionEnergyPayload::FIELD_DATA_JSON, $json);

        $materialCode = self::SOURCE_TO_MATERIAL[$data['energySource']];
        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];

        $this->emissionFactorResolver->accumulateAmountForMaterial(
            $materialCode,
            $data['energyKwh'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $totalEmissions = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult($totalEmissions, [
            'form' => 'consumption_energy',
            'studyReferenceYear' => $studyYear,
            'materialCode' => $materialCode,
            'energySource' => $data['energySource'],
            'energyKwh' => $data['energyKwh'],
            'impactKg' => $totalEmissions,
            'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{energySource: string, energyKwh: float}
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $source = isset($row['energySource']) ? trim((string) $row['energySource']) : '';
        if ($source === '' || !isset(self::SOURCE_TO_MATERIAL[$source])) {
            throw new BadRequestHttpException('Invalid energy source.');
        }

        $energyKwh = isset($row['energyKwh']) ? (float) $row['energyKwh'] : 0.0;
        if ($energyKwh < 0) {
            throw new BadRequestHttpException('Electricity consumption must be >= 0.');
        }

        return [
            'energySource' => $source,
            'energyKwh' => $energyKwh,
        ];
    }
}
