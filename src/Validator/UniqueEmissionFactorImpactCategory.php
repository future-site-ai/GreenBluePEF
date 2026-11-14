<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
class UniqueEmissionFactorImpactCategory extends Constraint
{
    public string $message = 'A record with this Emission Factor and Impact Category already exists.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
