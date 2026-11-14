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
 * Equipment & gear: selected material code -> DB factor by study criteria.
 */
final class DivingEquipmentGearFormPersister
{
    private const MATERIAL_BCD = 'EQUIP_BCD_FIXED';

    private const MATERIAL_REGULATOR = 'EQUIP_REGULATOR_FIXED';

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
        if (!DivingFormCodes::isEquipmentGearPeriod($formCode)) {
            throw new BadRequestHttpException('Unsupported diving equipment & gear form code.');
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
        $this->answerJsonUpserter->upsert($submission, DivingEquipmentGearPayload::FIELD_DATA_JSON, $json);

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];

        $perCategoryKg = [];

        $suitsCode = $data['suits']['materialCode'];
        $perCategoryKg['suits'] = $this->emissionFactorResolver->accumulateAmountForMaterial(
            $suitsCode,
            $data['suits']['count'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $finsCode = $data['fins']['materialCode'];
        $perCategoryKg['fins'] = $this->emissionFactorResolver->accumulateAmountForMaterial(
            $finsCode,
            $data['fins']['count'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $toolsCode = $data['tools']['materialCode'];
        $perCategoryKg['tools'] = $this->emissionFactorResolver->accumulateAmountForMaterial(
            $toolsCode,
            $data['tools']['count'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $tanksCode = $data['tanks']['materialCode'];
        $perCategoryKg['tanks'] = $this->emissionFactorResolver->accumulateAmountForMaterial(
            $tanksCode,
            $data['tanks']['count'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $perCategoryKg['bcd'] = $this->emissionFactorResolver->accumulateAmountForMaterial(
            self::MATERIAL_BCD,
            $data['bcd']['count'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $perCategoryKg['regulator'] = $this->emissionFactorResolver->accumulateAmountForMaterial(
            self::MATERIAL_REGULATOR,
            $data['regulator']['count'],
            $study,
            $totalsByImpactCategoryCode,
        );

        $totalKg = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult($totalKg, [
            'form' => 'diving_equipment_gear',
            'studyReferenceYear' => $studyYear,
            'perCategoryKg' => $perCategoryKg,
            'totalKg' => $totalKg,
            'emissionsKgByImpactCategory' => $totalsByImpactCategoryCode,
            'data' => $data,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, mixed>
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $suits = $this->normalizeMaterialRow($row['suits'] ?? null, DivingEquipmentMaterialLists::suits(), 'suits');
        $fins = $this->normalizeMaterialRow($row['fins'] ?? null, DivingEquipmentMaterialLists::fins(), 'fins');
        $tools = $this->normalizeMaterialRow($row['tools'] ?? null, DivingEquipmentMaterialLists::tools(), 'tools');
        $tanks = $this->normalizeMaterialRow($row['tanks'] ?? null, DivingEquipmentMaterialLists::tanks(), 'tanks');
        $bcd = $this->normalizeCountOnly($row['bcd'] ?? null, 'bcd');
        $regulator = $this->normalizeCountOnly($row['regulator'] ?? null, 'regulator');

        return [
            'suits' => $suits,
            'fins' => $fins,
            'tools' => $tools,
            'tanks' => $tanks,
            'bcd' => $bcd,
            'regulator' => $regulator,
        ];
    }

    /**
     * @param list<array{name: string, code: string}> $allowed
     *
     * @return array{materialCode: string, count: float}
     */
    private function normalizeMaterialRow(mixed $block, array $allowed, string $label): array
    {
        if (!\is_array($block)) {
            throw new BadRequestHttpException('Invalid '.$label.' block.');
        }

        $materialCode = isset($block['materialCode']) ? trim((string) $block['materialCode']) : '';
        if (!DivingEquipmentMaterialLists::isAllowedMaterialCode($materialCode, $allowed)) {
            throw new BadRequestHttpException('Invalid material for '.$label.'.');
        }

        $count = isset($block['count']) ? (float) $block['count'] : 0.0;
        if ($count < 0) {
            throw new BadRequestHttpException('Count must be >= 0.');
        }

        return [
            'materialCode' => $materialCode,
            'count' => $count,
        ];
    }

    /**
     * @return array{count: float}
     */
    private function normalizeCountOnly(mixed $block, string $label): array
    {
        if (!\is_array($block)) {
            throw new BadRequestHttpException('Invalid '.$label.' block.');
        }

        $count = isset($block['count']) ? (float) $block['count'] : 0.0;
        if ($count < 0) {
            throw new BadRequestHttpException('Count must be >= 0.');
        }

        return ['count' => $count];
    }
}
