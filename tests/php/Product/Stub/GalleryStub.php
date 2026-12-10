<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Assets\Image;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\List\ArrayList;

/**
 * Stands in for silvershop-suite/product-gallery: more photos of a product, after its own.
 */
class GalleryStub extends Extension implements TestOnly
{
    /**
     * @var list<Image>
     */
    public static array $images = [];

    public function getAllImages(): ArrayList
    {
        return ArrayList::create(array_values(array_filter([$this->getOwner()->Image(), ...self::$images])));
    }
}
