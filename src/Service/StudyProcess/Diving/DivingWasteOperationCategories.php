<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Diving;

/**
 * Diving operation waste by equipment category (Q1_WASTE_MANAGEMENT legacy shape).
 *
 * @return list<array{id: string, label: string}>
 */
final class DivingWasteOperationCategories
{
    public static function all(): array
    {
        return [
            ['id' => 'suits', 'label' => 'Diving Suits'],
            ['id' => 'tools', 'label' => 'Fins, Masks, Snorkels'],
            ['id' => 'bcds', 'label' => 'BCDs'],
            ['id' => 'regulators', 'label' => 'Regulators'],
            ['id' => 'aluminium-tanks', 'label' => 'Aluminium Tanks'],
            ['id' => 'steel-tanks', 'label' => 'Steel Tanks'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function ids(): array
    {
        return array_column(self::all(), 'id');
    }

    public static function isAllowedId(string $id): bool
    {
        return \in_array($id, self::ids(), true);
    }
}
