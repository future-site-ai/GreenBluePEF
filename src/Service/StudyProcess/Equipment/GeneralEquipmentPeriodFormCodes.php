<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Equipment;

final class GeneralEquipmentPeriodFormCodes
{
    public const GENERAL_EQUIPMENT_PERIOD = 'GENERAL_EQUIPMENT_PERIOD';

    public static function isGeneralEquipmentPeriod(string $code): bool
    {
        return $code === self::GENERAL_EQUIPMENT_PERIOD;
    }
}
