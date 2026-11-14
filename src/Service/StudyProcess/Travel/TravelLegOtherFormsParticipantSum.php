<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Travel;

use App\Entity\ServiceQuestion;
use App\Entity\Study;
use App\Repository\FormSubmissionRepository;

/**
 * Sums participants saved on the "other" travel-leg form(s) for the same study (excluding one service question).
 */
final class TravelLegOtherFormsParticipantSum
{
    public function __construct(
        private readonly FormSubmissionRepository $formSubmissionRepository,
    ) {
    }

    public function sumForStudyExcludingServiceQuestion(Study $study, ServiceQuestion $excludeSq): float
    {
        $total = 0.0;
        $studyType = $study->getStudyType();
        $codes = TravelLegFormCodes::all();

        foreach ($study->getService()->getServiceQuestions() as $sq) {
            if ($sq->getDeletedAt() !== null) {
                continue;
            }
            if ($sq->getId() === $excludeSq->getId()) {
                continue;
            }
            if ($studyType !== $sq->getStudyType()) {
                continue;
            }
            $question = $sq->getQuestion();
            if ($question === null) {
                continue;
            }
            $isTravelLegQuestion = false;
            foreach ($question->getForms() as $form) {
                $c = $form->getCode();
                if ($c !== null && \in_array($c, $codes, true)) {
                    $isTravelLegQuestion = true;
                    break;
                }
            }
            if (!$isTravelLegQuestion) {
                continue;
            }

            $submission = $this->formSubmissionRepository->findOneBy([
                'study' => $study,
                'serviceQuestion' => $sq,
            ]);
            if ($submission === null || $submission->getDeletedAt() !== null) {
                continue;
            }
            foreach ($submission->getFormSubmissionAnswers() as $answer) {
                if (!TravelLegPayload::matchesStoredLegsField($answer->getFieldCode())) {
                    continue;
                }
                $raw = $answer->getValue();
                if ($raw === null || $raw === '') {
                    continue;
                }
                try {
                    $rows = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    continue;
                }
                if (!\is_array($rows)) {
                    continue;
                }
                foreach ($rows as $row) {
                    if (!\is_array($row)) {
                        continue;
                    }
                    $p = isset($row['participants']) ? (float) $row['participants'] : 0.0;
                    if ($p > 0) {
                        $total += $p;
                    }
                }
            }
        }

        return $total;
    }

    /**
     * Total participants across all travel-leg form submissions for this study (domestic + non-domestic, saved data).
     */
    public function sumForAllTravelLegForms(Study $study): float
    {
        $total = 0.0;
        $studyType = $study->getStudyType();
        $codes = TravelLegFormCodes::all();

        foreach ($study->getService()->getServiceQuestions() as $sq) {
            if ($sq->getDeletedAt() !== null) {
                continue;
            }
            if ($studyType !== $sq->getStudyType()) {
                continue;
            }
            $question = $sq->getQuestion();
            if ($question === null) {
                continue;
            }
            $isTravelLegQuestion = false;
            foreach ($question->getForms() as $form) {
                $c = $form->getCode();
                if ($c !== null && \in_array($c, $codes, true)) {
                    $isTravelLegQuestion = true;
                    break;
                }
            }
            if (!$isTravelLegQuestion) {
                continue;
            }

            $submission = $this->formSubmissionRepository->findOneBy([
                'study' => $study,
                'serviceQuestion' => $sq,
            ]);
            if ($submission === null || $submission->getDeletedAt() !== null) {
                continue;
            }
            foreach ($submission->getFormSubmissionAnswers() as $answer) {
                if (!TravelLegPayload::matchesStoredLegsField($answer->getFieldCode())) {
                    continue;
                }
                $raw = $answer->getValue();
                if ($raw === null || $raw === '') {
                    continue;
                }
                try {
                    $rows = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    continue;
                }
                if (!\is_array($rows)) {
                    continue;
                }
                foreach ($rows as $row) {
                    if (!\is_array($row)) {
                        continue;
                    }
                    $p = isset($row['participants']) ? (float) $row['participants'] : 0.0;
                    if ($p > 0) {
                        $total += $p;
                    }
                }
            }
        }

        return $total;
    }
}
