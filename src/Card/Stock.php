<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\DataObject;

/**
 * What silvershop/stock knows about a product or variation. Without that module, or without a stock record, the stock
 * isn't kept: then it is neither sold out nor in stock. A date of a course (silvershop-suite/courses) can have its own
 * number of seats: then those count, also without that module.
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
        $seats = self::seats($buyable);
        if ($seats !== null) {
            return $seats;
        }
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

        return $quantity > 0 || self::hasRecord($buyable) ? max(0, $quantity) : null;
    }

    private static function isAvailable(DataObject $buyable): ?bool
    {
        $seats = self::seats($buyable);
        if ($seats !== null) {
            return $seats > 0;
        }
        if (!$buyable->hasMethod('getWarehouseStock') || !$buyable->hasMethod('hasAvailableStock')) {
            return null;
        }

        return self::hasRecord($buyable) ? (bool) $buyable->hasAvailableStock() : null;
    }

    /**
     * The seats left on a date with seats of its own, otherwise null.
     */
    private static function seats(DataObject $buyable): ?int
    {
        $seats = $buyable->hasMethod('seatsLeft') ? $buyable->seatsLeft() : null;

        return $seats === null ? null : max(0, (int) $seats);
    }

    /**
     * Whether the stock is kept. Newer versions of the module keep the records for the rest of the request.
     */
    private static function hasRecord(DataObject $buyable): bool
    {
        if ($buyable->hasMethod('getWarehouseStockRecords')) {
            return $buyable->getWarehouseStockRecords() !== [];
        }

        return $buyable->hasMethod('getWarehouseStock') && (bool) $buyable->getWarehouseStock()?->exists();
    }
}
