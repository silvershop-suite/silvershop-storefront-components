<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\List\ArrayList;

/**
 * Stands in for silvershop-suite/product-bundles on the product with SKU "bundle".
 */
class BundleStub extends Extension implements TestOnly
{
    /**
     * @var list<BundleItemStub>
     */
    public static array $required = [];

    /**
     * @var list<BundleItemStub>
     */
    public static array $optional = [];

    /**
     * @var list<BundleItemStub>
     */
    public static array $groups = [];

    public function RequiredItems(): ArrayList
    {
        return $this->list(self::$required);
    }

    public function OptionalItems(): ArrayList
    {
        return $this->list(self::$optional);
    }

    public function ChoiceGroups(): ArrayList
    {
        return $this->list(self::$groups);
    }

    public function getComponentsPrice(): float
    {
        $prices = array_map(
            static fn (BundleItemStub $item): float => $item->getSubTotal(),
            $this->RequiredItems()->toArray()
        );

        return (float) array_sum($prices);
    }

    public function HasSavings(): bool
    {
        return $this->getComponentsPrice() > $this->getOwner()->sellingPrice();
    }

    public function updateFormClass(string &$formClass): void
    {
        if ($this->isBundle()) {
            $formClass = BundleFormStub::class;
        }
    }

    /**
     * @param list<BundleItemStub> $items
     */
    private function list(array $items): ArrayList
    {
        return ArrayList::create($this->isBundle() ? $items : []);
    }

    private function isBundle(): bool
    {
        return $this->getOwner()->InternalItemID === 'bundle';
    }
}
