<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Travel;

/**
 * Travel-leg forms (domestic + non-domestic) share one JSON blob per form_submission_answer.
 *
 * @see TravelLegFormPersister
 */
final class TravelLegPayload
{
    /** Stored in form_submission_answer.field_code; value is JSON array of legs. */
    public const FIELD_LEGS_JSON = 'travel_leg_rows_json';

    /** @deprecated Previous key; still recognized when loading existing data. */
    private const LEGACY_FIELD_LEGS_JSON = 'domestic_participants_legs_json';

    public static function matchesStoredLegsField(?string $fieldCode): bool
    {
        return $fieldCode === self::FIELD_LEGS_JSON || $fieldCode === self::LEGACY_FIELD_LEGS_JSON;
    }
}
