<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Confirmation\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * What silvershop-suite/shipping-myparcel adds to an order: a carrier's parcel point to collect from. Its summary
 * method has the same name as click-and-collect's (PHP method names ignore case), as in that module.
 */
class OrderParcelPointStub extends Extension implements TestOnly
{
    private static array $db = [
        'StubParcelPoint' => 'Boolean',
    ];

    public function IsMyParcelPickup(): bool
    {
        return (bool) $this->getOwner()->getField('StubParcelPoint');
    }

    public function MyParcelPickupSummary(): string
    {
        return '<strong>Parcel shop Spar</strong><br>Dorpsstraat 1';
    }
}
