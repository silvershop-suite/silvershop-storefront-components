<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Cart;

use SilverShop\Model\Order;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * The field silvershop/shipping adds to an order.
 *
 * @extends Extension<Order&static>
 */
class ShippingMethodExtension extends Extension implements TestOnly
{
    private static array $db = [
        'ShippingMethodID' => 'Int',
    ];
}
