<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverShop\Model\Variation\Variation;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Stands in for silvershop-suite/product-gallery on products and variations: its own photo first, then the gallery. A
 * variation without anything has what the product has.
 */
class GalleryMediaStub extends Extension implements TestOnly
{
    private static array $has_many = [
        'GalleryItems' => GalleryItemStub::class . '.Parent',
    ];

    /**
     * @var list<string> whose gallery was asked for
     */
    public static array $asked = [];

    public function getAllMedia(): ArrayList
    {
        $owner = $this->getOwner();
        self::$asked[] = (string) $owner->InternalItemID;
        $media = ArrayList::create();
        if ($owner->Image()?->exists()) {
            $media->push(ArrayData::create(['Image' => $owner->Image(), 'Title' => $owner->Title]));
        }
        foreach ($owner->GalleryItems() as $item) {
            $image = $item->Image()->exists() ? $item->Image() : null;
            $media->push(ArrayData::create([
                'Title' => $item->Title,
                'GalleryItemID' => $item->ID,
                'EmbedSrc' => $item->EmbedSrc,
                'Image' => $item->EmbedSrc ? null : $image,
                'Poster' => $item->EmbedSrc ? $image : null,
            ]));
        }

        return $media->count() === 0 && $owner instanceof Variation ? $owner->Product()->getAllMedia() : $media;
    }
}
