<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Travel;

/**
 * Travel-leg forms share the same UI and JSON payload; calculations differ elsewhere.
 */
final class TravelLegFormCodes
{
    public const DOMESTIC = 'TOTAL_N_O_DOMESTIC_PARTICIPANTS_PERIOD';
    public const NON_DOMESTIC = 'TOTAL_N_O_N_DOMESTIC_PARTICIPANTS_PERIOD';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::DOMESTIC, self::NON_DOMESTIC];
    }

    public static function isTravelLeg(string $code): bool
    {
        return \in_array($code, self::all(), true);
    }
}
