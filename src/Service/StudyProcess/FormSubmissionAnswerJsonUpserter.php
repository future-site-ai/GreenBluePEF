<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\FormSubmission;
use App\Entity\FormSubmissionAnswer;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Upserts a single JSON blob on form_submission_answer for a given field_code.
 */
final class FormSubmissionAnswerJsonUpserter
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function upsert(FormSubmission $submission, string $fieldCode, string $json): void
    {
        $kept = false;
        foreach ($submission->getFormSubmissionAnswers()->toArray() as $answer) {
            if ($answer->getFieldCode() !== $fieldCode) {
                continue;
            }
            if (!$kept) {
                $answer->setValue($json);
                $kept = true;
            } else {
                $submission->removeFormSubmissionAnswer($answer);
                $this->em->remove($answer);
            }
        }

        if (!$kept) {
            $answer = new FormSubmissionAnswer();
            $answer->setFormSubmission($submission);
            $answer->setFieldCode($fieldCode);
            $answer->setValue($json);
            $submission->addFormSubmissionAnswer($answer);
        }
    }
}
