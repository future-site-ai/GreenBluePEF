<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Waste;

final class WasteWaterManagementFormCodes
{
    public const SERVICE_WASTE_WATER_MANAGEMENT_PER_PERIOD = 'SERVICE_WASTE_WATER_MANAGEMENT_PER_PERIOD';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::SERVICE_WASTE_WATER_MANAGEMENT_PER_PERIOD];
    }

    public static function isWasteWaterManagement(string $code): bool
    {
        return \in_array($code, self::all(), true);
    }
}
