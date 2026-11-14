<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

/**
 * Returned after persisting a study-process form: totals for DB + optional payload for JSON response (UI).
 *
 * @phpstan-type Payload array<string, mixed>
 */
final readonly class StudyProcessFormPersistResult
{
    /**
     * @param Payload $payload Form-specific breakdown / display values (no emission factors required on client).
     */
    public function __construct(
        public ?float $totalEmissions,
        public array $payload = [],
    ) {
    }

    /**
     * @return array{ok: true, totalEmissions: float|null, payload: Payload}
     */
    public function toJsonResponseBody(): array
    {
        return [
            'ok' => true,
            'totalEmissions' => $this->totalEmissions,
            'payload' => $this->payload,
        ];
    }
}
