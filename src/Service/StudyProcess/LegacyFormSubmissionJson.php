<?php

declare(strict_types=1);

namespace App\Service\StudyProcess;

/**
 * Maps older stored JSON (numeric factors in payload) to current option-key shapes for prefilling forms.
 */
final class LegacyFormSubmissionJson
{
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function wasteWater(array $data): array
    {
        if (isset($data['managementOption'])) {
            return $data;
        }
        if (!isset($data['wayValue'])) {
            return $data;
        }
        $v = (float) $data['wayValue'];
        $map = [
            0.44 => 'collected',
            0.10 => 'reused',
            0.005 => 'discharge_sea',
            0.006 => 'no_specific_treatment',
        ];
        foreach ($map as $factor => $code) {
            if (abs($v - $factor) < 1e-9) {
                $data['managementOption'] = $code;
                break;
            }
        }
        if (!isset($data['managementOption'])) {
            $data['managementOption'] = 'collected';
        }
        unset($data['wayValue']);

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function consumptionEnergy(array $data): array
    {
        if (isset($data['energySource'])) {
            return $data;
        }
        if (!isset($data['energyFactor'])) {
            return $data;
        }
        $v = (float) $data['energyFactor'];
        $map = [
            0.03 => 'green',
            0.37 => 'grid',
            0.80 => 'diesel_generator',
            0.25 => 'biofuel',
        ];
        foreach ($map as $factor => $code) {
            if (abs($v - $factor) < 1e-9) {
                $data['energySource'] = $code;
                break;
            }
        }
        if (!isset($data['energySource'])) {
            $data['energySource'] = 'green';
        }
        unset($data['energyFactor']);

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function consumptionWater(array $data): array
    {
        if (isset($data['waterSource'])) {
            return $data;
        }
        if (!isset($data['waterFactor'])) {
            return $data;
        }
        $v = (float) $data['waterFactor'];
        $map = [
            0.059 => 'rain_harvest',
            0.344 => 'municipal',
            1.5 => 'desalinated',
            0.334 => 'imported_mainland',
        ];
        foreach ($map as $factor => $code) {
            if (abs($v - $factor) < 1e-9) {
                $data['waterSource'] = $code;
                break;
            }
        }
        if (!isset($data['waterSource'])) {
            $data['waterSource'] = 'rain_harvest';
        }
        unset($data['waterFactor']);
        if (isset($data['imported']) && $data['imported'] === 1 && !isset($data['distanceKm'])) {
            $data['distanceKm'] = 0.0;
        }

        return $data;
    }
}
