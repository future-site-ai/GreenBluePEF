<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Diving;

final class DivingFormCodes
{
    public const WASTE_MANAGEMENT_PERIOD = 'DIVING_WASTE_MANAGEMENT_PERIOD';

    public const TANK_FILLING_PERIOD = 'DIVING_TANK_FILLING_PERIOD';

    public const EQUIPMENT_GEAR_PERIOD = 'DIVING_EQUIPMENT_GEAR_PERIOD';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::WASTE_MANAGEMENT_PERIOD,
            self::TANK_FILLING_PERIOD,
            self::EQUIPMENT_GEAR_PERIOD,
        ];
    }

    public static function isDivingForm(string $code): bool
    {
        return \in_array($code, self::all(), true);
    }

    public static function isWasteManagementPeriod(string $code): bool
    {
        return $code === self::WASTE_MANAGEMENT_PERIOD;
    }

    public static function isTankFillingPeriod(string $code): bool
    {
        return $code === self::TANK_FILLING_PERIOD;
    }

    public static function isEquipmentGearPeriod(string $code): bool
    {
        return $code === self::EQUIPMENT_GEAR_PERIOD;
    }
}
