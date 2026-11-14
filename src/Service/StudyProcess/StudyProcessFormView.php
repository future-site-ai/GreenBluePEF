<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

/**
 * View model returned by StudyProcessFormFactory: Twig path + variables for {% include %}.
 */
final readonly class StudyProcessFormView
{
    /**
     * @param array<string, mixed> $variables
     */
    public function __construct(
        public string $template,
        public array $variables,
    ) {
    }

    /**
     * @return array{template: string, variables: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'template' => $this->template,
            'variables' => $this->variables,
        ];
    }
}
