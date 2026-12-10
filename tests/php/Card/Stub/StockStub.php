<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Stands in for silvershop/stock on products and variations: the stock per SKU, none kept for any other.
 */
class StockStub extends Extension implements TestOnly
{
    /**
     * @var array<string, int>
     */
    public static array $stock = [];

    public static bool $isUnlimited = false;

    /**
     * @var array<string, int> in the carts of other customers
     */
    public static array $inCarts = [];

    public function getWarehouseStock(): ArrayList
    {
        $stock = self::$stock[$this->getOwner()->InternalItemID] ?? null;

        return ArrayList::create($stock === null ? [] : [ArrayData::create(['Quantity' => $stock])]);
    }

    public function hasAvailableStock(int $require = 1): bool
    {
        return (self::$stock[$this->getOwner()->InternalItemID] ?? 0) - $this->getTotalStockInCarts() >= $require;
    }

    public function getTotalStockInCarts(): int
    {
        return self::$inCarts[$this->getOwner()->InternalItemID] ?? 0;
    }

    public function getWarehouseStockQuantity(): int
    {
        return self::$stock[$this->getOwner()->InternalItemID] ?? 0;
    }

    public function hasWarehouseWithUnlimitedStock(): bool
    {
        return self::$isUnlimited;
    }

    public function canPurchase(mixed $member = null, int $quantity = 1): bool
    {
        return !$this->getWarehouseStock()->exists() || $this->hasAvailableStock($quantity);
    }
}
