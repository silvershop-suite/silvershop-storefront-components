<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverShop\Model\OrderItem;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Takes the exact amount from what is added, as silvershop-suite/decimal-quantity does, and remembers what core called.
 */
class MeasureOrderStub extends Extension implements TestOnly
{
    /**
     * @var list<string>
     */
    public static array $calls = [];

    /**
     * @param array<string, mixed> $filter
     */
    public function afterAdd(OrderItem $item, mixed $buyable, mixed $quantity, array $filter): void
    {
        self::$calls[] = 'add ' . $quantity;
        $item->setField('QuantityDecimal', $filter['quantitydecimal'] ?? 0);
    }

    /**
     * @param array<string, mixed> $filter
     */
    public function afterSetQuantity(OrderItem $item, mixed $buyable, mixed $quantity, array $filter): void
    {
        self::$calls[] = 'set ' . $quantity;
        $item->setField('QuantityDecimal', $filter['quantitydecimal'] ?? 0);
    }
}
