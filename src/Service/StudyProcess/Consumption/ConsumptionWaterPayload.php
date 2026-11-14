<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Consumption;

final class ConsumptionWaterPayload
{
    /** JSON: { waterFactor: float, waterM3: float, imported: 0|1, distanceKm: float } */
    public const FIELD_DATA_JSON = 'consumption_water_data_json';
}
