<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Equipment;

use App\Entity\FormSubmission;
use App\Entity\Material;
use App\Entity\Study;
use App\Repository\FormSubmissionRepository;
use App\Repository\MaterialRepository;
use App\Service\StudyProcess\EmissionFactorResolver;
use App\Service\StudyProcess\FormSubmissionAnswerJsonUpserter;
use App\Service\StudyProcess\FormSubmissionImpactTotalsWriter;
use App\Service\StudyProcess\StudyProcessFormPersistResult;
use App\Service\StudyProcess\StudyProcessServiceQuestionResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * General equipment materials linked to ServiceQuestion: quantity × DB emission factor by material code.
 */
final class GeneralEquipmentPeriodFormPersister
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormSubmissionRepository $formSubmissionRepository,
        private readonly MaterialRepository $materialRepository,
        private readonly StudyProcessServiceQuestionResolver $serviceQuestionResolver,
        private readonly FormSubmissionAnswerJsonUpserter $answerJsonUpserter,
        private readonly FormSubmissionImpactTotalsWriter $impactTotalsWriter,
        private readonly EmissionFactorResolver $emissionFactorResolver,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows Each row: materialId (int), quantity (float), checked (bool)
     */
    public function persist(Study $study, int $serviceQuestionId, string $formCode, array $rows): StudyProcessFormPersistResult
    {
        $serviceQuestion = $this->serviceQuestionResolver->resolve($study, $serviceQuestionId, $formCode);
        if (!GeneralEquipmentPeriodFormCodes::isGeneralEquipmentPeriod($formCode)) {
            throw new BadRequestHttpException('Unsupported general equipment period form code.');
        }

        /** @var array<int, true> $allowedIds */
        $allowedIds = [];
        foreach ($serviceQuestion->getMaterials() as $m) {
            $mid = $m->getId();
            if ($mid !== null) {
                $allowedIds[$mid] = true;
            }
        }

        $items = $this->normalizeItems($rows, $allowedIds);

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

        $data = ['items' => $items];
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $this->answerJsonUpserter->upsert($submission, GeneralEquipmentPeriodPayload::FIELD_DATA_JSON, $json);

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
                throw new BadRequestHttpException(sprintf(
                    'Material "%s" has no code; cannot resolve emission factor.',
                    $material->getName() ?? (string) $materialId,
                ));
            }

            try {
                $lineImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                    $code,
                    $quantity,
                    $study,
                    $totalsByImpactCategoryCode,
                );
            } catch (\RuntimeException $e) {
                throw new BadRequestHttpException($e->getMessage(), $e);
            }

            $linePayload[] = [
                'materialId' => $materialId,
                'name' => (string) ($material->getName() ?? ''),
                'quantity' => $quantity,
                'impactKg' => $lineImpact,
            ];
        }

        $totalKg = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult($totalKg, [
            'form' => 'general_equipment_period',
            'studyReferenceYear' => $studyYear,
            'impactKg' => $totalKg,
            'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
            'lines' => $linePayload,
            'data' => $data,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<int, true>          $allowedIds
     *
     * @return list<array{materialId: int, quantity: float}>
     */
    private function normalizeItems(array $rows, array $allowedIds): array
    {
        /** @var list<array{materialId: int, quantity: float}> $out */
        $out = [];

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            if (!isset($row['materialId'])) {
                continue;
            }
            $materialId = (int) $row['materialId'];
            if ($materialId <= 0 || !isset($allowedIds[$materialId])) {
                throw new BadRequestHttpException('Invalid material selection.');
            }
            $checked = isset($row['checked']) ? (bool) $row['checked'] : true;
            if (!$checked) {
                continue;
            }
            $quantity = isset($row['quantity']) ? (float) $row['quantity'] : 0.0;
            if ($quantity <= 0.0) {
                continue;
            }
            $out[] = ['materialId' => $materialId, 'quantity' => $quantity];
        }

        return $out;
    }
}
