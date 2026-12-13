<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Product\PhotoShape;
use SilverStripe\Assets\Storage\AssetContainer;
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
     * @var \WeakMap<Product, array<int, AssetContainer|null>>|null
     */
    private ?\WeakMap $photos = null;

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
     * The product's photo (or the shop's default product image) for a card, this wide: cut by the server to the
     * photo shape of the product ({@see PhotoShape}), square without one, or with its own height for "as uploaded".
     * Null without a photo.
     */
    public function SilverShopCardPhoto(int|string $width): ?AssetContainer
    {
        $product = $this->getOwner();
        $width = max(1, (int) $width);
        $this->photos ??= new \WeakMap();
        $photos = $this->photos[$product] ?? [];
        if (!array_key_exists($width, $photos)) {
            $photos[$width] = PhotoShape::photo($product->Image(), PhotoShape::of($product), $width);
            $this->photos[$product] = $photos;
        }

        return $photos[$width];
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
        $range = $this->priceRange($product);
        $price = $range ? $range->Min : DBField::create_field('Currency', ProductStatus::of($product)->sellingPrice());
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

    /**
     * Core's price range (ProductVariationsExtension::PriceRange()): the lowest and highest price of the variations
     * that have one of their own. On the product page from the variations it has already, so they aren't asked again.
     */
    private function priceRange(Product $product): ?ArrayData
    {
        $variations = ProductStatus::of($product)->passedVariations();
        if ($variations === null) {
            return $product->hasMethod('PriceRange') ? $product->PriceRange() : null;
        }
        $prices = [];
        foreach ($variations as $variation) {
            if ((float) $variation->Price > 0 || Product::config()->get('allow_zero_price')) {
                $prices[] = ProductStatus::of($variation)->sellingPrice();
            }
        }
        if ($prices === []) {
            return null;
        }

        return ArrayData::create([
            'HasRange' => min($prices) != max($prices),
            'Min' => DBField::create_field('Currency', min($prices)),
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
