<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Confirmation\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * What silvershop-suite/delivery-scheduling adds to a shipping method: what the customer chooses with it (`none` for a
 * carrier that plans its own delivery).
 */
class ShippingMethodScheduleStub extends Extension implements TestOnly
{
    private static array $db = [
        'ScheduleChoice' => 'Varchar(10)',
    ];
}
