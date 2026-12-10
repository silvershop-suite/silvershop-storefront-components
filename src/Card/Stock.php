<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\DataObject;

/**
 * What silvershop/stock knows about a product or variation. Without that module, or without a stock record, the stock
 * isn't kept: then it is neither sold out nor in stock.
 */
final class Stock
{
    private const EXTENSION = 'SilverShop\Stock\Extensions\ProductStockExtension';

    public static function isSoldOut(DataObject $buyable): bool
    {
        return self::isAvailable($buyable) === false;
    }

    public static function isInStock(DataObject $buyable): bool
    {
        return self::isAvailable($buyable) === true;
    }

    /**
     * How many can be ordered. Null when the stock isn't kept or has no end, and when the shop goes on selling without
     * any.
     */
    public static function left(DataObject $buyable): ?int
    {
        if (
            !$buyable->hasMethod('getWarehouseStock')
            || !$buyable->hasMethod('getWarehouseStockQuantity')
            || !$buyable->hasMethod('hasWarehouseWithUnlimitedStock')
            || $buyable->hasWarehouseWithUnlimitedStock()
            || Config::inst()->get(self::EXTENSION, 'allow_out_of_stock_purchase')
        ) {
            return null;
        }
        $quantity = (int) $buyable->getWarehouseStockQuantity();
        if ($quantity > 0 && $buyable->hasMethod('getTotalStockInCarts')) {
            // The module doesn't sell what is in somebody else's cart.
            $quantity -= (int) $buyable->getTotalStockInCarts();
        }

        return $quantity > 0 || $buyable->getWarehouseStock()?->exists() ? max(0, $quantity) : null;
    }

    private static function isAvailable(DataObject $buyable): ?bool
    {
        if (!$buyable->hasMethod('getWarehouseStock') || !$buyable->hasMethod('hasAvailableStock')) {
            return null;
        }

        return $buyable->getWarehouseStock()?->exists() ? (bool) $buyable->hasAvailableStock() : null;
    }
}
