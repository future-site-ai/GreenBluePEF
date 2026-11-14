<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\BoatTrip;

final class BoatTripsFormCodes
{
    public const SERVICE_BOAT_TRIPS_PERIOD = 'SERVICE_BOAT_TRIPS_PERIOD';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::SERVICE_BOAT_TRIPS_PERIOD];
    }

    public static function isBoatTripsPeriod(string $code): bool
    {
        return \in_array($code, self::all(), true);
    }
}
