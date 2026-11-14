<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Waste;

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

final class WasteWaterManagementFormPersister
{
    /** Client `managementOption` values → open-factor material codes (kgCO₂eq/m³). */
    private const OPTION_TO_MATERIAL = [
        'collected' => 'WASTEWATER_COLLECTED_SEWER',
        'reused' => 'WASTEWATER_REUSED_CLOSED_LOOP',
        'discharge_sea' => 'WASTEWATER_DISCHARGE_SEA',
        'no_specific_treatment' => 'WASTEWATER_NO_SPECIFIC_INDEX',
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
        if (!WasteWaterManagementFormCodes::isWasteWaterManagement($formCode)) {
            throw new BadRequestHttpException('Unsupported waste-water form code.');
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
        $this->answerJsonUpserter->upsert($submission, WasteWaterManagementPayload::FIELD_DATA_JSON, $json);

        $materialCode = self::OPTION_TO_MATERIAL[$data['managementOption']];
        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];

        $this->emissionFactorResolver->accumulateAmountForMaterial(
            $materialCode,
            $data['amountM3'],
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
            'form' => 'waste_water',
            'studyReferenceYear' => $studyYear,
            'materialCode' => $materialCode,
            'managementOption' => $data['managementOption'],
            'amountM3' => $data['amountM3'],
            'impactKg' => $totalEmissions,
            'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{managementOption: string, amountM3: float}
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $option = isset($row['managementOption']) ? trim((string) $row['managementOption']) : '';
        if ($option === '' || !isset(self::OPTION_TO_MATERIAL[$option])) {
            throw new BadRequestHttpException('Invalid management option.');
        }

        $amountM3 = isset($row['amountM3']) ? (float) $row['amountM3'] : 0.0;
        if ($amountM3 < 0) {
            throw new BadRequestHttpException('Total waste water must be >= 0.');
        }

        return [
            'managementOption' => $option,
            'amountM3' => $amountM3,
        ];
    }
}
