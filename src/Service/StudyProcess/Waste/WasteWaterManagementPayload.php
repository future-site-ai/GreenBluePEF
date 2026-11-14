<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Waste;

final class WasteWaterManagementPayload
{
    /** Single JSON object: { wayValue: float, amountM3: float } */
    public const FIELD_DATA_JSON = 'waste_water_management_data_json';
}
