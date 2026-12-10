<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverStripe\Assets\Image;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * A site with a logo of its own for the header, and another one for core's emails.
 */
class BrandStub extends Extension implements TestOnly
{
    private static array $has_one = [
        'Logo' => Image::class,
    ];

    public function ShopEmailBrand(): string
    {
        return (string) $this->getOwner()->config()->get('stub_brand');
    }
}
