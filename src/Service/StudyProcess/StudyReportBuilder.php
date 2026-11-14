<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\ServiceQuestion;
use App\Entity\Study;
use App\Repository\FormSubmissionRepository;

final class StudyReportBuilder
{
    public function __construct(
        private readonly FormSubmissionRepository $formSubmissionRepository,
    ) {
    }

    /**
     * @return array{
     *   categories: list<array{
     *      categoryName: string,
     *      categoryNumericTotal: float,
     *      items: list<array{
     *          serviceQuestionId: int,
     *          questionLabel: string,
     *          answeredFields: int,
     *          numericTotal: float,
     *          updatedAt: ?\DateTime,
     *          isAnswered: bool
     *      }>
     *   }>,
     *   impactCategoryUnits: list<string>,
     *   totalQuestions: int,
     *   answeredQuestions: int,
     *   grandNumericTotal: float
     * }
     */
    public function build(Study $study): array
    {
        /** @var array<string, array{category: ?\App\Entity\Category, categoryName: string, items: list<array{serviceQuestionId: int, questionLabel: string, answeredFields: int, numericTotal: float, updatedAt: ?\DateTime, isAnswered: bool}>}> $buckets */
        $buckets = [];
        $totalQuestions = 0;
        $answeredQuestions = 0;
        $grandNumericTotal = 0.0;
        $impactCategoryUnits = [];

        foreach ($study->getService()->getServiceQuestions() as $serviceQuestion) {
            if (!$this->isQuestionApplicableToStudy($serviceQuestion, $study)) {
                continue;
            }

            $question = $serviceQuestion->getQuestion();
            if ($question === null) {
                continue;
            }

            $submission = $this->formSubmissionRepository->findOneBy([
                'study' => $study,
                'serviceQuestion' => $serviceQuestion,
                'deleted_at' => null,
            ]);

            $answeredFields = 0;
            $numericTotal = 0.0;
            $updatedAt = null;

            if ($submission !== null) {
                $updatedAt = $submission->getUpdatedAt() ?? $submission->getCreatedAt();
                foreach ($submission->getFormSubmissionAnswers() as $answer) {
                    $raw = $answer->getValue();
                    if ($raw === null || trim($raw) === '') {
                        continue;
                    }

                    ++$answeredFields;
                }

                foreach ($submission->getFormSubmissionImpactTotals() as $impactTotal) {
                    $numericTotal += $impactTotal->getTotalValue() ?? 0.0;

                    $unit = $impactTotal->getImpactCategory()?->getUnit();
                    if ($unit !== null && trim($unit) !== '') {
                        $impactCategoryUnits[trim($unit)] = true;
                    }
                }
            }

            // Forms can be auto-saved with empty/default values; treat zero impact as not answered.
            $isAnswered = $numericTotal != 0.0;
            ++$totalQuestions;
            if ($isAnswered) {
                ++$answeredQuestions;
            }
            $grandNumericTotal += $numericTotal;

            $category = $question->getCategory();
            $bucketKey = $category !== null ? (string) $category->getId() : '0';
            if (!isset($buckets[$bucketKey])) {
                $buckets[$bucketKey] = [
                    'category' => $category,
                    'categoryName' => $category !== null ? (string) $category : 'Other',
                    'items' => [],
                ];
            }

            $buckets[$bucketKey]['items'][] = [
                'serviceQuestionId' => (int) $serviceQuestion->getId(),
                'questionLabel' => (string) $question,
                'answeredFields' => $answeredFields,
                'numericTotal' => $numericTotal,
                'updatedAt' => $updatedAt,
                'isAnswered' => $isAnswered,
            ];
        }

        foreach ($buckets as &$bucket) {
            usort(
                $bucket['items'],
                static fn (array $a, array $b): int => strcasecmp($a['questionLabel'], $b['questionLabel'])
            );
        }
        unset($bucket);

        uasort(
            $buckets,
            static function (array $a, array $b): int {
                $aCat = $a['category'] ?? null;
                $bCat = $b['category'] ?? null;

                if ($aCat === null && $bCat === null) {
                    return strcasecmp($a['categoryName'], $b['categoryName']);
                }
                if ($aCat === null) {
                    return 1;
                }
                if ($bCat === null) {
                    return -1;
                }

                $cmp = $aCat->getSortOrder() <=> $bCat->getSortOrder();
                if ($cmp !== 0) {
                    return $cmp;
                }

                return strcasecmp($a['categoryName'], $b['categoryName']);
            }
        );

        return [
            'categories' => array_map(
                static fn (array $bucket): array => [
                    'categoryName' => $bucket['categoryName'],
                    'categoryNumericTotal' => array_sum(array_column($bucket['items'], 'numericTotal')),
                    'items' => $bucket['items'],
                ],
                array_values($buckets)
            ),
            'impactCategoryUnits' => array_keys($impactCategoryUnits),
            'totalQuestions' => $totalQuestions,
            'answeredQuestions' => $answeredQuestions,
            'grandNumericTotal' => $grandNumericTotal,
        ];
    }

    private function isQuestionApplicableToStudy(ServiceQuestion $serviceQuestion, Study $study): bool
    {
        if ($serviceQuestion->getDeletedAt() !== null) {
            return false;
        }

        if ($serviceQuestion->getService()?->getId() !== $study->getService()?->getId()) {
            return false;
        }

        return $serviceQuestion->getStudyType()?->getCode() === $study->getStudyType()?->getCode();
    }
}
