<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Assets\Image;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * A photo or video in the gallery of silvershop-suite/product-gallery.
 */
class GalleryItemStub extends DataObject implements TestOnly
{
    private static string $table_name = 'StorefrontComponents_GalleryItemStub';

    private static array $db = [
        'Title' => 'Varchar',
        'EmbedSrc' => 'Varchar',
    ];

    private static array $has_one = [
        'Parent' => DataObject::class,
        'Image' => Image::class,
    ];
}
