<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Compare;

use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Card\Stock;
use SilverStripe\Core\Extension;
use SilverStripe\Model\ArrayData;

/**
 * A product in the compare part: the link that adds or removes it, and whether it can be had.
 *
 * @extends Extension<Product&static>
 */
class ProductCompareExtension extends Extension
{
    /**
     * Adds the product to the comparison, or takes it out when it is in there. Empty while the part is off.
     */
    public function SilverShopCompareLink(): string
    {
        $action = $this->SilverShopIsCompared() ? 'remove/' : 'add/';

        return (string) ComparePart::comparison()?->Link($action . $this->getOwner()->ID);
    }

    /**
     * Only the first time: for a card that is kept for every visitor (silvershop-suite/card-cache).
     */
    public function SilverShopCompareAddLink(): string
    {
        return (string) ComparePart::comparison()?->Link('add/' . $this->getOwner()->ID);
    }

    public function SilverShopIsCompared(): bool
    {
        return in_array((int) $this->getOwner()->ID, ComparePart::comparison()?->chosen() ?? [], true);
    }

    /**
     * Type and Label: sold out, made to order, only a few left, a download or in stock. Null when there is nothing to
     * say: it isn't for sale, or the shop doesn't keep its stock.
     */
    public function SilverShopCompareStatus(): ?ArrayData
    {
        $product = $this->getOwner();
        $status = ProductStatus::of($product);
        $facts = [
            ProductStatus::SOLD_OUT,
            ProductStatus::MADE_TO_ORDER,
            ProductStatus::LOW_STOCK,
            ProductStatus::DIGITAL,
        ];
        foreach ($facts as $type) {
            $fact = $status->fact($type);
            if ($fact) {
                return $fact;
            }
        }
        if (!$status->canPurchase()) {
            return null;
        }
        foreach ($status->passedVariations() ?: [$product] as $buyable) {
            if (Stock::isInStock($buyable)) {
                return ArrayData::create([
                    'Type' => 'in-stock',
                    'Label' => _t('SilverShop\Storefront.InStock', 'In stock'),
                ]);
            }
        }

        return null;
    }
}
