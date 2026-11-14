<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Consumption;

final class ConsumptionEnergyFormCodes
{
    public const SERVICE_CONSUMPTION_ENERGY_PERIOD = 'SERVICE_CONSUMPTION_ENERGY_PERIOD';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::SERVICE_CONSUMPTION_ENERGY_PERIOD];
    }

    public static function isConsumptionEnergy(string $code): bool
    {
        return \in_array($code, self::all(), true);
    }
}
