<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Diving;

/**
 * Filling system options for tank filling.
 *
 * @return list<array{name: string, code: string}>
 */
final class DivingCompressorOptions
{
    public static function all(): array
    {
        return [
            ['name' => 'Standard High‑Pressure Air Compressor', 'code' => 'EQUIP_FILLING_STANDARD_HP'],
            ['name' => 'Partial‑Pressure Blending', 'code' => 'EQUIP_FILLING_PARTIAL_PRESSURE'],
            ['name' => 'Continuous Blending', 'code' => 'EQUIP_FILLING_CONTINUOUS'],
            ['name' => 'others', 'code' => 'EQUIP_FILLING_OTHERS'],
        ];
    }

    public static function isAllowedCode(string $code): bool
    {
        foreach (self::all() as $row) {
            if ($row['code'] === $code) {
                return true;
            }
        }

        return false;
    }

}
