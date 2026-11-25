<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Cart;

use SilverShop\Model\Modifiers\OrderModifier;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for silvershop/shipping's order line.
 */
class OpenShippingModifier extends OrderModifier implements TestOnly
{
    private static string $table_name = 'SilverShop_Test_OpenShippingModifier';

    private static string $singular_name = 'Delivery';

    public function required(): bool
    {
        return true;
    }

    public function value($incoming): int|float
    {
        return $this->Order()->getField('ShippingMethodID') ? 4.95 : 0;
    }
}
