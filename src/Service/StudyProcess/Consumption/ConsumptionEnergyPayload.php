<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Consumption;

final class ConsumptionEnergyPayload
{
    /** JSON: { energyFactor: float, energyKwh: float } */
    public const FIELD_DATA_JSON = 'consumption_energy_data_json';
}
