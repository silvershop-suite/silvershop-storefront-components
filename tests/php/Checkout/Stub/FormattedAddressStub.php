<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Address::FormattedAddressLines() as silvershop-suite/address-formats adds it.
 */
class FormattedAddressStub extends Extension implements TestOnly
{
    public function FormattedAddressLines(): ArrayList
    {
        $address = $this->getOwner();

        return ArrayList::create([
            ArrayData::create(['Line' => $address->Address]),
            ArrayData::create(['Line' => $address->PostalCode . ' ' . $address->City]),
        ]);
    }
}
