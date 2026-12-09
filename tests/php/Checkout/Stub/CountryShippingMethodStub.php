<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverShop\Model\Address;
use SilverShop\Shipping\Model\ShippingMethod;
use SilverShop\Shipping\ShippingPackage;
use SilverStripe\Dev\TestOnly;

/**
 * A silvershop/shipping method for one country only (like a zoned method), or a pickup that needs no address (like
 * click-and-collect's): a fixed fee.
 *
 * @property float $Fee
 * @property ?string $OnlyCountry
 * @property bool $IsPickup
 */
class CountryShippingMethodStub extends ShippingMethod implements TestOnly
{
    private static string $table_name = 'StorefrontComponents_CountryShippingMethodStub';

    private static array $db = [
        'Fee' => 'Currency',
        'OnlyCountry' => 'Varchar(2)',
        'IsPickup' => 'Boolean',
    ];

    public function calculateRate(ShippingPackage $package, Address $address): float|int|null
    {
        if (!$this->IsPickup && $this->OnlyCountry && $address->Country !== $this->OnlyCountry) {
            return $this->CalculatedRate = null;
        }

        return $this->CalculatedRate = (float) $this->Fee;
    }

    public function requiresAddress(): bool
    {
        return !$this->IsPickup;
    }
}
