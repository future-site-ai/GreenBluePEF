<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Diving;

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
 * Tank filling: kgCO₂eq/fill from DB (EQUIP_FILLING_* material codes), × {@see DivingCompressorOptions} fill count.
 */
final class DivingTankFillingFormPersister
{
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
        if (!DivingFormCodes::isTankFillingPeriod($formCode)) {
            throw new BadRequestHttpException('Unsupported diving tank filling form code.');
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
        $this->answerJsonUpserter->upsert($submission, DivingTankFillingPayload::FIELD_DATA_JSON, $json);

        $materialCode = $data['fillingSystemCode'];
        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];

        $this->emissionFactorResolver->accumulateAmountForMaterial(
            $materialCode,
            $data['fillCount'],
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
            'form' => 'diving_tank_filling',
            'studyReferenceYear' => $studyYear,
            'materialCode' => $materialCode,
            'impactKg' => $totalEmissions,
            'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
            'data' => $data,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{fillingSystemCode: string, fillCount: float}
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $fillingSystemCode = isset($row['fillingSystemCode']) ? trim((string) $row['fillingSystemCode']) : '';
        if (!DivingCompressorOptions::isAllowedCode($fillingSystemCode)) {
            throw new BadRequestHttpException('Invalid filling system.');
        }

        $fillCount = isset($row['fillCount']) ? (float) $row['fillCount'] : 0.0;
        if ($fillCount < 0) {
            throw new BadRequestHttpException('Fill count must be >= 0.');
        }

        return [
            'fillingSystemCode' => $fillingSystemCode,
            'fillCount' => $fillCount,
        ];
    }
}
