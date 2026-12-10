<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverStripe\CMS\Controllers\ModelAsController;
use SilverStripe\Core\Extension;
use SilverStripe\i18n\i18n;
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

    /**
     * Per product: all products share one extension object.
     *
     * @var \WeakMap<Product, ArrayData>|null
     */
    private ?\WeakMap $cards = null;

    /**
     * HasPrice, Price and IsFrom (the variations have different prices, or what has to be chosen for a bundle has),
     * CanPurchase, Action ('add', 'choose' or '')
     * and Badge (null, or its Type and Label: see {@see ProductStatus}).
     */
    public function SilverShopCard(): ArrayData
    {
        $this->cards ??= new \WeakMap();

        return $this->cards[$this->getOwner()] ??= $this->describe();
    }

    /**
     * The stars of silvershop-suite/reviews: Value (in the customer's notation, "4,6"), Average (for search engines,
     * "4.6"), Filled (how wide that is when a star is 24 wide) and Count. Null without an approved review.
     */
    public function SilverShopRating(): ?ArrayData
    {
        $product = $this->getOwner();
        $count = $this->ask($product, 'ReviewsEnabled') === false ? 0 : (int) $this->ask($product, 'RatingCount');
        $average = $count > 0 ? (float) $this->ask($product, 'AverageRating') : 0.0;
        if ($average <= 0) {
            return null;
        }
        $format = new \NumberFormatter(i18n::get_locale(), \NumberFormatter::DECIMAL);
        $format->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        return ArrayData::create([
            'Value' => (string) $format->format($average),
            'Average' => (string) round($average, 1),
            'Filled' => (int) round(min(5, $average) * 24),
            'Count' => $count,
        ]);
    }

    private function describe(): ArrayData
    {
        $product = $this->getOwner();
        // The same price as on the product page.
        $range = $product->hasMethod('PriceRange') ? $product->PriceRange() : null;
        $price = $range ? $range->Min : DBField::create_field('Currency', $product->sellingPrice());
        $bundle = Bundle::of($product)?->price();
        if ($bundle) {
            $price = DBField::create_field('Currency', $bundle['price']);
        }
        $hasPrice = (float) $price->getValue() > 0 || (bool) Product::config()->get('allow_zero_price');
        $status = ProductStatus::of($product);
        $canPurchase = $status->canPurchase();

        return ArrayData::create([
            'HasPrice' => $hasPrice,
            'Price' => $price,
            'IsFrom' => $bundle ? $bundle['price'] < $bundle['highest'] : $range && $range->HasRange,
            'CanPurchase' => $canPurchase,
            'Action' => $canPurchase ? $this->action() : '',
            'Badge' => $hasPrice ? $status->fact(ProductStatus::SOLD_OUT) : null,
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
     * What a method of an optional module answers; null without that module.
     */
    private function ask(DataObject $object, string $method): mixed
    {
        return $object->hasMethod($method) ? $object->{$method}() : null;
    }
}
