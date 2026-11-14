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

final class DivingWasteManagementFormPersister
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
        if (!DivingFormCodes::isWasteManagementPeriod($formCode)) {
            throw new BadRequestHttpException('Unsupported diving waste management form code.');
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
        $this->answerJsonUpserter->upsert($submission, DivingWasteManagementPayload::FIELD_DATA_JSON, $json);

        /** @var array<string, float> $totalsByImpactCategoryCode */
        $totalsByImpactCategoryCode = [];
        $recyclingHeadlineSum = 0.0;
        $landfillHeadlineSum = 0.0;
        /** @var array<string, array{recyclingImpactKg: float, landfillImpactKg: float}> $perCategory */
        $perCategory = [];

        foreach (DivingWasteOperationCategories::ids() as $id) {
            [$recyclingCode, $landfillCode] = self::materialCodesForCategory($id);
            $block = $data['categories'][$id];
            $recKg = $block['recyclingKg'];
            $landKg = $block['landfillKg'];

            $recImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                $recyclingCode,
                $recKg,
                $study,
                $totalsByImpactCategoryCode,
            );
            $landImpact = $this->emissionFactorResolver->accumulateAmountForMaterial(
                $landfillCode,
                $landKg,
                $study,
                $totalsByImpactCategoryCode,
            );

            $recyclingHeadlineSum += $recImpact;
            $landfillHeadlineSum += $landImpact;
            $perCategory[$id] = [
                'recyclingImpactKg' => $recImpact,
                'landfillImpactKg' => $landImpact,
            ];
        }

        $grandTotal = $this->emissionFactorResolver->headlineTotalFromTotals($totalsByImpactCategoryCode);
        $studyYear = $this->emissionFactorResolver->resolveStudyReferenceYear($study);

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult($grandTotal, [
            'form' => 'diving_waste_management',
            'studyReferenceYear' => $studyYear,
            'recyclingTotalKg' => $recyclingHeadlineSum,
            'landfillTotalKg' => $landfillHeadlineSum,
            'grandTotalKg' => $grandTotal,
            'perCategory' => $perCategory,
            'data' => $data,
        ]);
    }

    /**
     * @return array{0: string, 1: string} [recycling material code, landfill material code]
     */
    private static function materialCodesForCategory(string $id): array
    {
        return match ($id) {
            'suits' => ['WASTE_DIVING_SUITS_RECYCLING', 'WASTE_DIVING_SUITS_LANDFILL'],
            'tools' => ['WASTE_DIVING_TOOLS_RECYCLING', 'WASTE_DIVING_TOOLS_LANDFILL'],
            'bcds' => ['WASTE_DIVING_BCDS_RECYCLING', 'WASTE_DIVING_BCDS_LANDFILL'],
            'regulators' => ['WASTE_DIVING_REGULATORS_RECYCLING', 'WASTE_DIVING_REGULATORS_LANDFILL'],
            'aluminium-tanks' => ['WASTE_DIVING_ALUMINIUM_TANKS_RECYCLING', 'WASTE_DIVING_ALUMINIUM_TANKS_LANDFILL'],
            'steel-tanks' => ['WASTE_DIVING_STEEL_TANKS_RECYCLING', 'WASTE_DIVING_STEEL_TANKS_LANDFILL'],
            default => throw new BadRequestHttpException('Unknown diving waste category: '.$id),
        };
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{categories: array<string, array{recyclingKg: float, landfillKg: float}>}
     */
    private function normalizeData(array $rows): array
    {
        $row = $rows[0] ?? null;
        if (!\is_array($row)) {
            throw new BadRequestHttpException('Invalid payload.');
        }

        $categoriesIn = $row['categories'] ?? null;
        if (!\is_array($categoriesIn)) {
            throw new BadRequestHttpException('Missing categories.');
        }

        $categories = [];
        foreach (DivingWasteOperationCategories::ids() as $id) {
            $block = $categoriesIn[$id] ?? null;
            if (!\is_array($block)) {
                throw new BadRequestHttpException('Invalid category block: '.$id);
            }
            $categories[$id] = [
                'recyclingKg' => $this->nonNegativeFloat($block['recyclingKg'] ?? 0),
                'landfillKg' => $this->nonNegativeFloat($block['landfillKg'] ?? 0),
            ];
        }

        return ['categories' => $categories];
    }

    private function nonNegativeFloat(mixed $v): float
    {
        $x = isset($v) ? (float) $v : 0.0;
        if ($x < 0) {
            throw new BadRequestHttpException('Amounts must be >= 0.');
        }

        return $x;
    }
}
