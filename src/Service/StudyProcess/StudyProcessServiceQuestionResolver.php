<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

use App\Entity\ServiceQuestion;
use App\Entity\Study;
use App\Repository\ServiceQuestionRepository;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Resolves the service question for a study form submit and checks the form code exists on that question.
 */
final class StudyProcessServiceQuestionResolver
{
    public function __construct(
        private readonly ServiceQuestionRepository $serviceQuestionRepository,
    ) {
    }

    public function resolve(Study $study, int $serviceQuestionId, string $formCode): ServiceQuestion
    {
        $serviceQuestion = $this->serviceQuestionRepository->find($serviceQuestionId);
        if ($serviceQuestion === null) {
            throw new BadRequestHttpException('Invalid service question.');
        }
        if ($serviceQuestion->getDeletedAt() !== null) {
            throw new BadRequestHttpException('Invalid service question.');
        }
        if ($serviceQuestion->getService() !== $study->getService()
            || $serviceQuestion->getStudyType() !== $study->getStudyType()) {
            throw new BadRequestHttpException('Service question does not match this study.');
        }

        $question = $serviceQuestion->getQuestion();
        if ($question === null) {
            throw new BadRequestHttpException('Invalid question.');
        }

        foreach ($question->getForms() as $form) {
            if ($form->getCode() === $formCode) {
                return $serviceQuestion;
            }
        }

        throw new BadRequestHttpException('Form code does not belong to this service question.');
    }
}
