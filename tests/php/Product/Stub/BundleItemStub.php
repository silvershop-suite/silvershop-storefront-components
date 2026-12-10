<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * Stands in for the records of silvershop-suite/product-bundles: a product in a bundle, and a group to choose from.
 */
class BundleItemStub extends ArrayData implements TestOnly
{
    public Product|Variation|null $buyable = null;

    /**
     * @var list<self>
     */
    public array $items = [];

    public static function item(int $id, Product|Variation|null $buyable, int $quantity = 1): self
    {
        $item = self::create(['ID' => $id, 'Quantity' => $quantity]);
        $item->buyable = $buyable;

        return $item;
    }

    /**
     * @param list<self> $items
     */
    public static function group(int $id, string $title, int $minimum, int $maximum, array $items): self
    {
        $group = self::create(['ID' => $id, 'Title' => $title, 'MinChoices' => $minimum, 'MaxChoices' => $maximum]);
        $group->items = $items;

        return $group;
    }

    public function Buyable(): Product|Variation|null
    {
        return $this->buyable;
    }

    public function getSubTotal(): float
    {
        return ($this->buyable?->sellingPrice() ?? 0.0) * (int) $this->getField('Quantity');
    }

    public function Items(): ArrayList
    {
        return ArrayList::create($this->items);
    }
}
