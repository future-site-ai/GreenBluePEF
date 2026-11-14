<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Diving;

/**
 * Material options for equipment & gear (material codes in data/emission-factors).
 */
final class DivingEquipmentMaterialLists
{
    /**
     * @return list<array{name: string, code: string}>
     */
    public static function suits(): array
    {
        return [
            ['name' => 'Neoprene', 'code' => 'EQUIP_SUITS_NEOPRENE'],
            ['name' => 'Lycra / Spandex', 'code' => 'EQUIP_SUITS_LYCRA_SPANDEX'],
            ['name' => 'Nylon', 'code' => 'EQUIP_SUITS_NYLON'],
            ['name' => 'Polyester', 'code' => 'EQUIP_SUITS_POLYESTER'],
            ['name' => 'Latex / Silicone', 'code' => 'EQUIP_SUITS_LATEX_SILICONE'],
            ['name' => 'Crushed Neoprene Dry Suit', 'code' => 'EQUIP_SUITS_CRUSHED_NEOPRENE_DRY'],
            ['name' => 'Trilaminate Dry Suit', 'code' => 'EQUIP_SUITS_TRILAMINATE_DRY'],
            ['name' => 'Vulcanized Rubber Dry Suit', 'code' => 'EQUIP_SUITS_VULCANIZED_RUBBER_DRY'],
            ['name' => 'others', 'code' => 'EQUIP_SUITS_OTHERS'],
        ];
    }

    /**
     * @return list<array{name: string, code: string}>
     */
    public static function fins(): array
    {
        return [
            ['name' => 'Rubber', 'code' => 'EQUIP_FINS_RUBBER'],
            ['name' => 'Thermoplastic Elastomers (TPE)', 'code' => 'EQUIP_FINS_TPE'],
            ['name' => 'Polypropylene (PP)', 'code' => 'EQUIP_FINS_PP'],
            ['name' => 'Silicone', 'code' => 'EQUIP_FINS_SILICONE'],
            ['name' => 'Polycarbonate', 'code' => 'EQUIP_FINS_POLYCARBONATE'],
            ['name' => 'PVC', 'code' => 'EQUIP_FINS_PVC'],
            ['name' => 'ABS', 'code' => 'EQUIP_FINS_ABS'],
            ['name' => 'others', 'code' => 'EQUIP_FINS_OTHERS'],
        ];
    }

    /**
     * @return list<array{name: string, code: string}>
     */
    public static function tools(): array
    {
        return [
            ['name' => 'Rubber', 'code' => 'EQUIP_TOOLS_RUBBER'],
            ['name' => 'Thermoplastic Elastomers (TPE)', 'code' => 'EQUIP_TOOLS_TPE'],
            ['name' => 'Polypropylene (PP)', 'code' => 'EQUIP_TOOLS_PP'],
            ['name' => 'Silicone', 'code' => 'EQUIP_TOOLS_SILICONE'],
            ['name' => 'Polycarbonate', 'code' => 'EQUIP_TOOLS_POLYCARBONATE'],
            ['name' => 'PVC', 'code' => 'EQUIP_TOOLS_PVC'],
            ['name' => 'ABS', 'code' => 'EQUIP_TOOLS_ABS'],
            ['name' => 'others', 'code' => 'EQUIP_TOOLS_OTHERS'],
        ];
    }

    /**
     * @return list<array{name: string, code: string}>
     */
    public static function tanks(): array
    {
        return [
            ['name' => 'Aluminium', 'code' => 'EQUIP_TANKS_ALUMINIUM'],
            ['name' => 'Steel', 'code' => 'EQUIP_TANKS_STEEL'],
            ['name' => 'others', 'code' => 'EQUIP_TANKS_OTHERS'],
        ];
    }

    /**
     * @param list<array{name: string, code: string}> $list
     */
    public static function isAllowedMaterialCode(string $code, array $list): bool
    {
        foreach ($list as $row) {
            if ($row['code'] === $code) {
                return true;
            }
        }

        return false;
    }

}
