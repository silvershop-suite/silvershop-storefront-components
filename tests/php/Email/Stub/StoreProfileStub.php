<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverStripe\Assets\Image;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * The shop's details as silvershop-suite/store-profile and silvershop-suite/invoicing keep them.
 */
class StoreProfileStub extends Extension implements TestOnly
{
    private static array $db = [
        'ShopName' => 'Varchar',
        'LegalName' => 'Varchar',
        'VatNumber' => 'Varchar',
        'ContactEmail' => 'Varchar',
        'ContactPhone' => 'Varchar',
        'StoreStreet' => 'Varchar',
        'StorePostcode' => 'Varchar',
        'StoreCity' => 'Varchar',
        'StoreCountryCode' => 'Varchar',
        'InvoiceRegistrationNumber' => 'Varchar',
    ];

    private static array $has_one = [
        'Logo' => Image::class,
    ];

    public function StoreProfileName(): string
    {
        return (string) ($this->getOwner()->ShopName ?: $this->getOwner()->Title);
    }
}
