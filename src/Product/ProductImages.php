<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Page\Product;
use SilverStripe\Assets\Image;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The photos of a product: its own (with silvershop-suite/product-gallery all of them), then those of its variations,
 * each photo once. The shop's default image is only here when there is nothing else.
 */
final class ProductImages
{
    /**
     * @var \WeakMap<Product, self>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * @var array<int, ArrayData> by image ID: Image, Alt and Number (from 1)
     */
    private array $images = [];

    private function __construct(Product $product)
    {
        $title = (string) $product->Title;
        $own = $product->hasMethod('getAllImages') ? $product->getAllImages() : [$product->Image()];
        foreach ($own as $image) {
            $this->add($image, $title);
        }

        $variations = [];
        foreach (ProductChoices::of($product)->variations() as $row) {
            $image = $row['variation']->Image();
            if ($image->exists()) {
                // Several sizes of one colour often share a photo: it is called after what they have in common.
                $values = $variations[$image->ID][1] ?? $row['values'];
                $variations[$image->ID] = [$image, array_intersect_assoc($values, $row['values'])];
            }
        }
        if ($variations !== [] && !$product->getField('ImageID') && count($this->images) === 1) {
            $this->images = [];
        }
        foreach ($variations as [$image, $values]) {
            $names = [$title];
            foreach ($values as $option => $value) {
                $names[] = (string) ProductChoices::of($product)->values($option)[$value]->Value;
            }
            $this->add($image, implode(', ', $names));
        }
    }

    public static function of(Product $product): self
    {
        self::$products ??= new \WeakMap();

        return self::$products[$product] ??= new self($product);
    }

    /**
     * @return ArrayList<ArrayData>
     */
    public function list(): ArrayList
    {
        return ArrayList::create(array_values($this->images));
    }

    /**
     * Which photo this is, from 1; 0 for none.
     */
    public function number(int $image): int
    {
        return (int) ($this->images[$image]->Number ?? 0);
    }

    private function add(?Image $image, string $alt): void
    {
        // A file that is missing or damaged has no smaller version.
        if (!$image || isset($this->images[$image->ID]) || !$image->exists() || !$image->FitMax(1200, 1200)) {
            return;
        }

        $this->images[$image->ID] = ArrayData::create([
            'Image' => $image,
            'Alt' => $alt,
            'Number' => count($this->images) + 1,
        ]);
    }
}
