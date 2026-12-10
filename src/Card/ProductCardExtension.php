<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Extension\ProductVariationsExtension;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverStripe\CMS\Controllers\ModelAsController;
use SilverStripe\Core\Extension;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;

/**
 * What a product card shows besides the product's own title, link and image, worked out once per product. Nothing here
 * depends on the visitor's cart, so a card can be cached.
 *
 * @extends Extension<Product&static>
 */
class ProductCardExtension extends Extension
{
    public const ACTION_ADD = 'add';

    public const ACTION_CHOOSE = 'choose';

    public const BADGE_SOLD_OUT = 'sold-out';

    /**
     * Per product: all products share one extension object.
     *
     * @var \WeakMap<Product, ArrayData>|null
     */
    private ?\WeakMap $cards = null;

    /**
     * HasPrice, Price and IsFrom (the variations have different prices), Action ('add', 'choose' or '') and Badge
     * (null, or its Type and Label).
     */
    public function SilverShopCard(): ArrayData
    {
        $this->cards ??= new \WeakMap();

        return $this->cards[$this->getOwner()] ??= $this->describe();
    }

    private function describe(): ArrayData
    {
        $product = $this->getOwner();
        // The same price as on the product page.
        $range = $product->hasMethod('PriceRange') ? $product->PriceRange() : null;
        $price = $range ? $range->Min : DBField::create_field('Currency', $product->sellingPrice());
        $hasPrice = (float) $price->getValue() > 0 || (bool) Product::config()->get('allow_zero_price');
        $canPurchase = $product->canPurchase();

        return ArrayData::create([
            'HasPrice' => $hasPrice,
            'Price' => $price,
            'IsFrom' => $range && $range->HasRange,
            'Action' => $canPurchase ? $this->action() : '',
            'Badge' => !$canPurchase && $hasPrice && $this->isSoldOut()
                ? $this->badge(self::BADGE_SOLD_OUT, _t('SilverShop\Storefront.SoldOut', 'Sold out'))
                : null,
        ]);
    }

    private function action(): string
    {
        if (!CardPart::config()->get('show_button')) {
            return '';
        }

        return $this->needsChoice() ? self::ACTION_CHOOSE : self::ACTION_ADD;
    }

    /**
     * Whether the customer has something to choose on the product page first: its form isn't a plain one, it is sold by
     * measure (silvershop-suite/decimal-quantity) or the settings say so.
     */
    private function needsChoice(): bool
    {
        $product = $this->getOwner();
        foreach ((array) CardPart::config()->get('choice_products') as $class) {
            if (is_a($product, $class)) {
                return true;
            }
        }
        if ($this->ask($product, 'IsDecimalQuantity')) {
            return true;
        }

        $controller = ModelAsController::controller_for($product);

        return !$controller instanceof ProductController
            || !in_array($controller->getFormClass(), (array) CardPart::config()->get('plain_forms'), true);
    }

    /**
     * Whether stock (silvershop/stock) is why the product can't be bought. A product that isn't for sale, or not now,
     * is not sold out.
     */
    private function isSoldOut(): bool
    {
        $product = $this->getOwner();
        if (!$product->AllowPurchase || !Product::config()->get('global_allow_purchase')) {
            return false;
        }
        $variations = $product->hasExtension(ProductVariationsExtension::class)
            ? $product->Variations()->toArray()
            : [];
        foreach ($variations ?: [$product] as $buyable) {
            // Without a stock record the product's stock isn't kept.
            $isKept = (bool) $this->ask($buyable, 'getWarehouseStock')?->exists();
            if (!$isKept || $this->ask($buyable, 'hasAvailableStock')) {
                return false;
            }
        }

        return true;
    }

    private function badge(string $type, string $label): ArrayData
    {
        return ArrayData::create(['Type' => $type, 'Label' => $label]);
    }

    /**
     * What a method of an optional module answers; null without that module.
     */
    private function ask(DataObject $object, string $method): mixed
    {
        return $object->hasMethod($method) ? $object->{$method}() : null;
    }
}
