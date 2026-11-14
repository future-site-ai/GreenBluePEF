<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Consumption;

final class ConsumptionWaterFormCodes
{
    public const SERVICE_CONSUMPTION_WATER_PERIOD = 'SERVICE_CONSUMPTION_WATER_PERIOD';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::SERVICE_CONSUMPTION_WATER_PERIOD];
    }

    public static function isConsumptionWater(string $code): bool
    {
        return \in_array($code, self::all(), true);
    }
}
