<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverStripe\ORM\DataObject;

/**
 * What silvershop/stock knows about a product or variation. Without that module, or without a stock record, the stock
 * isn't kept: then it is neither sold out nor in stock.
 */
final class Stock
{
    public static function isSoldOut(DataObject $buyable): bool
    {
        return self::isAvailable($buyable) === false;
    }

    public static function isInStock(DataObject $buyable): bool
    {
        return self::isAvailable($buyable) === true;
    }

    private static function isAvailable(DataObject $buyable): ?bool
    {
        if (!$buyable->hasMethod('getWarehouseStock') || !$buyable->hasMethod('hasAvailableStock')) {
            return null;
        }

        return $buyable->getWarehouseStock()?->exists() ? (bool) $buyable->hasAvailableStock() : null;
    }
}
