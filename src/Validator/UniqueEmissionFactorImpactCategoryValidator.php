<?php

namespace App\Validator;

use App\Entity\EmissionFactorValue;
use App\Repository\EmissionFactorValueRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class UniqueEmissionFactorImpactCategoryValidator extends ConstraintValidator
{
    public function __construct(
        private readonly EmissionFactorValueRepository $repository
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueEmissionFactorImpactCategory) {
            throw new UnexpectedTypeException($constraint, UniqueEmissionFactorImpactCategory::class);
        }

        if (!$value instanceof EmissionFactorValue) {
            return;
        }

        $emissionFactor = $value->getEmissionFactor();
        $impactCategory = $value->getImpactCategory();

        if (!$emissionFactor || !$impactCategory) {
            return;
        }

        $duplicate = $this->repository->existsDuplicate(
            $emissionFactor->getId(),
            $impactCategory->getId(),
            $value->getId()
        );

        if ($duplicate) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }
}
