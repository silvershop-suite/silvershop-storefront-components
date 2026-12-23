<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverShop\Model\Address;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\List\ArrayList;

/**
 * Stands in for a module that says why a method isn't offered, such as silvershop-suite/delivery-zones.
 */
class ShippingNoticeStub extends Extension implements TestOnly
{
    /**
     * The country it has something to say about.
     */
    public static string $country = '';

    protected function updateSilverShopShippingNotice(string &$notice, Address $address, ArrayList $options): void
    {
        if (self::$country !== '' && $address->Country === self::$country) {
            $notice .= " We don't <b>deliver</b> there, choose from " . $options->count() . '.';
        }
    }
}
