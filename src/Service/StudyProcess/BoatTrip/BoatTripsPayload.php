<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\BoatTrip;

final class BoatTripsPayload
{
    /** JSON object: working days + fuel qty/trips (see BoatTripsFormPersister). */
    public const FIELD_DATA_JSON = 'boat_trips_period_data_json';
}
