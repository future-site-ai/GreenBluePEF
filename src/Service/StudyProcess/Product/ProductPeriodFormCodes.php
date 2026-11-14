<?php

declare(strict_types=1);

namespace App\Service\StudyProcess\Product;

final class ProductPeriodFormCodes
{
    public const PRODUCT_PERIOD = 'PRODUCT_PERIOD';

    public static function isProductPeriod(string $code): bool
    {
        return $code === self::PRODUCT_PERIOD;
    }
}
