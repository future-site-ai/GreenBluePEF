<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Waste;

/**
 * Office waste by material stream (Q2_WASTE_MANAGEMENT legacy shape).
 *
 * @return list<array{id: string, label: string}>
 */
final class OfficeWasteOperationCategories
{
    public static function all(): array
    {
        return [
            ['id' => 'plastic', 'label' => 'Plastic'],
            ['id' => 'metal', 'label' => 'Metal'],
            ['id' => 'paper', 'label' => 'Paper & Cardboard'],
            ['id' => 'glass', 'label' => 'Glass'],
            ['id' => 'organic', 'label' => 'Organic'],
            ['id' => 'dangerous-products', 'label' => 'Dangerous products'],
            ['id' => 'electronic-devices', 'label' => 'Electronic devices'],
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
