<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Travel;

use App\Entity\FormSubmission;
use App\Entity\Study;
use App\Repository\FormSubmissionRepository;
use App\Service\StudyProcess\FormSubmissionAnswerJsonUpserter;
use App\Service\StudyProcess\FormSubmissionImpactTotalsWriter;
use App\Service\StudyProcess\StudyProcessFormPersistResult;
use App\Service\StudyProcess\StudyProcessServiceQuestionResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Persists travel-leg rows (domestic and non-domestic) to form_submission / form_submission_answer.
 * Emission factors (per person·km) are loaded from {@see EmissionFactor} / {@see EmissionFactorValue}
 * by material codes (TRAVEL_* rows in data/emission-factors), study end-year, and per impact category.
 */
final class TravelLegFormPersister
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormSubmissionRepository $formSubmissionRepository,
        private readonly StudyProcessServiceQuestionResolver $serviceQuestionResolver,
        private readonly FormSubmissionAnswerJsonUpserter $answerJsonUpserter,
        private readonly TravelLegOtherFormsParticipantSum $travelLegOtherFormsParticipantSum,
        private readonly FormSubmissionImpactTotalsWriter $impactTotalsWriter,
        private readonly TravelLegImpactCalculator $travelLegImpactCalculator,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function persist(Study $study, int $serviceQuestionId, string $formCode, array $rows): StudyProcessFormPersistResult
    {
        $serviceQuestion = $this->serviceQuestionResolver->resolve($study, $serviceQuestionId, $formCode);
        if (!TravelLegFormCodes::isTravelLeg($formCode)) {
            throw new BadRequestHttpException('Unsupported travel-leg form code.');
        }

        $this->validateRows($study, $serviceQuestion, $rows);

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

        $json = json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $this->answerJsonUpserter->upsert($submission, TravelLegPayload::FIELD_LEGS_JSON, $json);

        $computed = $this->travelLegImpactCalculator->compute($study, $formCode, $rows);
        $totalsByImpactCategoryCode = $computed['totalsByImpactCategoryCode'];
        $breakdown = $computed['legs'];
        $totalEmissions = $computed['totalEmissions'];
        $studyYear = $computed['studyReferenceYear'];

        if ($totalsByImpactCategoryCode === []) {
            $this->impactTotalsWriter->replaceForSubmission($submission, []);
        } else {
            $this->impactTotalsWriter->replaceForSubmission($submission, $totalsByImpactCategoryCode);
        }
        $this->em->flush();

        return new StudyProcessFormPersistResult(
            $totalEmissions,
            [
                'form' => 'travel_legs',
                'studyReferenceYear' => $studyYear,
                'legs' => $breakdown,
            ],
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function validateRows(Study $study, \App\Entity\ServiceQuestion $serviceQuestion, array $rows): void
    {
        $studyMax = (float) ($study->getUnitNumber() ?? 0.0);
        $sumCurrent = 0.0;

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                throw new BadRequestHttpException('Invalid rows payload.');
            }
            $participants = isset($row['participants']) ? (float) $row['participants'] : 0.0;
            if ($participants <= 0) {
                continue;
            }
            $sumCurrent += $participants;
            $lat = $row['latitude'] ?? null;
            $lng = $row['longitude'] ?? null;
            if (!is_numeric($lat) || !is_numeric($lng)) {
                throw new BadRequestHttpException('Each row with participants must include latitude and longitude.');
            }
        }

        $sumOther = $this->travelLegOtherFormsParticipantSum->sumForStudyExcludingServiceQuestion($study, $serviceQuestion);
        if ($sumCurrent + $sumOther > $studyMax + 1e-9) {
            throw new BadRequestHttpException('Total participants across domestic and non-domestic forms exceeds the study limit.');
        }
    }
}
