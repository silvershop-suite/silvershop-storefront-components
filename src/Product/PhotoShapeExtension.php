<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;

/**
 * The "Photo shape" setting of a product or category: how the photos of the product (of the products in the category)
 * are framed on the product page and on product cards. Empty: like its category, else the shop's default. See
 * {@see PhotoShape}. A code, so it isn't translated (Fluent's field_exclude).
 *
 * @extends Extension<(Product|ProductCategory)&static>
 */
class PhotoShapeExtension extends Extension
{
    /**
     * @var array<string, string>
     */
    private static array $db = [
        'PhotoShape' => 'Varchar(30)',
    ];

    /**
     * The shape its photos get, for the class of the frame: see {@see PhotoShape::of()}. Of a category: what it gives
     * its products. '' for none.
     */
    public function SilverShopPhotoShape(): string
    {
        $owner = $this->getOwner();

        return $owner instanceof Product ? PhotoShape::of($owner) : PhotoShape::ofCategory($owner);
    }

    protected function updateCMSFields(FieldList $fields): void
    {
        // A product puts the fields of its extensions in the form itself: it would be there twice.
        $fields->removeByName('PhotoShape');
        if (!PhotoShape::isInUse()) {
            return;
        }
        $owner = $this->getOwner();
        [$shape, $from] = PhotoShape::inherited($owner);
        $label = $shape === '' ? '' : PhotoShape::label($shape);
        $empty = match (true) {
            $from === 'category' && $owner instanceof Product => _t(
                'SilverShop\Storefront.PhotoShapeFromCategory',
                'Like its category: {shape}',
                ['shape' => $label]
            ),
            $from === 'category' => _t(
                'SilverShop\Storefront.PhotoShapeFromParent',
                'Like the category above: {shape}',
                ['shape' => $label]
            ),
            $from === 'default' => _t('SilverShop\Storefront.PhotoShapeFromShop', 'Shop default: {shape}', [
                'shape' => $label,
            ]),
            default => _t('SilverShop\Storefront.PhotoShapeShopDefault', 'Shop default'),
        };
        $field = DropdownField::create('PhotoShape', $owner->fieldLabel('PhotoShape'), PhotoShape::options())
            ->setHasEmptyDefault(true)
            ->setEmptyString($empty)
            ->setDescription(implode(' ', [
                $owner instanceof Product
                    ? _t(
                        'SilverShop\Storefront.PhotoShapeProductHelp',
                        'The frame of the photos on the product page and on product cards.'
                    )
                    : _t(
                        'SilverShop\Storefront.PhotoShapeCategoryHelp',
                        'The frame of the photos of the products in this category and the ones below it, unless a '
                        . 'product has its own.'
                    ),
                _t(
                    'SilverShop\Storefront.PhotoShapeHelp',
                    'Portrait and landscape fill the frame, so the edges of a photo with another shape fall off; '
                    . 'enlarged, a photo is always whole.'
                ),
            ]));

        if ($owner instanceof Product) {
            // Next to the photo.
            $fields->insertAfter('Image', $field, false) ?? $fields->addFieldToTab('Root.Images', $field);
        } else {
            $fields->addFieldToTab('Root.Main', $field, 'Metadata');
        }
    }

    /**
     * @param array<string, string> $labels
     */
    protected function updateFieldLabels(array &$labels): void
    {
        $labels['PhotoShape'] = _t('SilverShop\Storefront.PhotoShape', 'Photo shape');
    }

    /**
     * A card that card-cache keeps shows the shape, which can also come from a category.
     *
     * @param list<string> $parts
     */
    protected function updateProductCardFingerprint(array &$parts): void
    {
        $owner = $this->getOwner();
        if ($owner instanceof Product) {
            $parts[] = 'shape:' . PhotoShape::of($owner);
        }
    }

    protected function onAfterWrite(): void
    {
        PhotoShape::reset();
    }

    protected function onAfterPublish(): void
    {
        PhotoShape::reset();
    }

    protected function onAfterUnpublish(): void
    {
        PhotoShape::reset();
    }

    protected function onAfterDelete(): void
    {
        PhotoShape::reset();
    }
}
