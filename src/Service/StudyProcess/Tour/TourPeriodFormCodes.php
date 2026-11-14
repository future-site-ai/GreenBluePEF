<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Tour;

final class TourPeriodFormCodes
{
    public const SERVICE_TOUR_PERIOD = 'SERVICE_TOUR_PERIOD';

    public static function isTourPeriod(string $code): bool
    {
        return $code === self::SERVICE_TOUR_PERIOD;
    }
}
