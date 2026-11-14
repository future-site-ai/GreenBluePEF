<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\FormSubmission;
use App\Entity\FormSubmissionImpactTotal;
use App\Entity\ImpactCategory;
use App\Repository\ImpactCategoryRepository;

/**
 * Replaces stored per–impact-category totals for a form submission (typically after recalculating from answers).
 *
 * Uses update-in-place plus insert/remove of rows. Avoids remove-all-then-insert in one flush: Doctrine can run
 * INSERT before DELETE and hit the unique (form_submission, impact_category) constraint.
 */
final class FormSubmissionImpactTotalsWriter
{
    /** Default PEF impact category (kg CO₂ eq, climate change). */
    public const DEFAULT_IMPACT_CATEGORY_CODE = 'CO2';

    public function __construct(
        private readonly ImpactCategoryRepository $impactCategoryRepository,
    ) {
    }

    /**
     * @param array<string, float> $totalsByImpactCategoryCode impact category `code` => total value
     *
     * @return float|null Sum of all values, or null if nothing was stored
     */
    public function replaceForSubmission(FormSubmission $submission, array $totalsByImpactCategoryCode): ?float
    {
        /** @var array<int, float> $valueByCategoryId */
        $valueByCategoryId = [];
        /** @var array<int, ImpactCategory> $categoryById */
        $categoryById = [];
        foreach ($totalsByImpactCategoryCode as $code => $value) {
            $category = $this->impactCategoryRepository->findOneBy(['code' => $code]);
            if ($category === null) {
                throw new \InvalidArgumentException(sprintf('Impact category with code "%s" not found.', $code));
            }
            $id = $category->getId();
            if ($id === null) {
                throw new \InvalidArgumentException(sprintf('Impact category "%s" has no id.', $code));
            }
            $valueByCategoryId[$id] = (float) $value;
            $categoryById[$id] = $category;
        }

        /** @var array<int, FormSubmissionImpactTotal> $existingByCategoryId */
        $existingByCategoryId = [];
        foreach ($submission->getFormSubmissionImpactTotals() as $row) {
            $cid = $row->getImpactCategory()?->getId();
            if ($cid !== null) {
                $existingByCategoryId[$cid] = $row;
            }
        }

        if ($valueByCategoryId === []) {
            foreach ($existingByCategoryId as $row) {
                $submission->removeFormSubmissionImpactTotal($row);
            }

            return null;
        }

        $sum = 0.0;
        foreach ($valueByCategoryId as $categoryId => $value) {
            if (isset($existingByCategoryId[$categoryId])) {
                $existingByCategoryId[$categoryId]->setTotalValue($value);
                unset($existingByCategoryId[$categoryId]);
            } else {
                $row = new FormSubmissionImpactTotal();
                $row->setImpactCategory($categoryById[$categoryId]);
                $row->setTotalValue($value);
                $submission->addFormSubmissionImpactTotal($row);
            }
            $sum += $value;
        }

        foreach ($existingByCategoryId as $row) {
            $submission->removeFormSubmissionImpactTotal($row);
        }

        return $sum;
    }

    public function replaceSingleCategory(
        FormSubmission $submission,
        float $total,
        string $impactCategoryCode = self::DEFAULT_IMPACT_CATEGORY_CODE,
    ): float {
        $result = $this->replaceForSubmission($submission, [$impactCategoryCode => $total]);

        return $result ?? 0.0;
    }
}
