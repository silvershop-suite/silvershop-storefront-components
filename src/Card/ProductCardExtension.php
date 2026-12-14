<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Currency\CurrencyService;
use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Product\PhotoShape;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\CMS\Controllers\ModelAsController;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;

/**
 * What a product card shows besides the product's own title, link and image, worked out once per product. Nothing here
 * depends on the visitor's cart, so a card can be cached (silvershop-suite/card-cache: see
 * {@see self::updateProductCardFingerprint()}).
 *
 * @extends Extension<Product&static>
 */
class ProductCardExtension extends Extension
{
    public const ACTION_ADD = 'add';

    public const ACTION_CHOOSE = 'choose';

    private const CARD_CACHE = 'SilverShop\CardCache\ProductCardCacheExtension';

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
     * @var \WeakMap<Product, array{rating: ArrayData|null}>|null
     */
    private ?\WeakMap $ratings = null;

    /**
     * HasPrice, Price and IsFrom (the variations have different prices, or what has to be chosen for a bundle has),
     * OldPrice (null unless the shop shows it, see {@see CardPart}) and Unit (what the price is for, like kg),
     * CanPurchase, IsSoldOut, Action ('add', 'choose' or ''), Badge (null, or its Type and Label: the first of
     * {@see CardPart}'s facts that is true) and Lines (Type and Text). See {@see ProductStatus} for the facts.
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
     * The brand of the product (silvershop-suite/brands) for a card: its name, or ''.
     */
    public function SilverShopCardBrand(): string
    {
        return CardList::brand($this->getOwner());
    }

    /**
     * The colours of the product (silvershop-suite/colors) for a card, or null: List (Name and Swatch, at most
     * {@see CardPart}'s max_colours), More (how many more there are) and Text (all of them, for a screen reader).
     */
    public function SilverShopCardColours(): ?ArrayData
    {
        $colours = CardList::colours($this->getOwner());
        if ($colours === []) {
            return null;
        }
        $max = max(1, (int) CardPart::config()->get('max_colours'));
        $names = implode(', ', array_column($colours, 'Name'));

        return ArrayData::create([
            'List' => ArrayList::create(array_map(ArrayData::create(...), array_slice($colours, 0, $max))),
            'More' => max(0, count($colours) - $max),
            'Text' => _t('SilverShop\Storefront.CardColours', 'Colours: {colours}', ['colours' => $names]),
        ]);
    }

    /**
     * The stars of silvershop-suite/reviews: Value (in the customer's notation, "4,6"), Average (for search engines,
     * "4.6"), Filled (how wide that is when a star is 24 wide) and Count. Null without an approved review.
     *
     * The average is the one the module keeps on the product for sorting, so a list of cards asks nothing for it.
     */
    public function SilverShopRating(): ?ArrayData
    {
        $product = $this->getOwner();
        $this->ratings ??= new \WeakMap();
        if (!isset($this->ratings[$product])) {
            $this->ratings[$product] = ['rating' => $this->rating($product)];
        }

        return $this->ratings[$product]['rating'];
    }

    /**
     * silvershop-suite/card-cache keeps a card until something in this changes: everything the card shows that isn't
     * the product's own fields. Only for this part's card (the module's card_template), with its version, so a site
     * never gets a card built from another template.
     *
     * @param list<string> $parts
     */
    protected function updateProductCardFingerprint(array &$parts): void
    {
        if (Config::inst()->get(self::CARD_CACHE, 'card_template') !== CardPart::TEMPLATE) {
            return;
        }
        $card = $this->SilverShopCard();
        $rating = $this->SilverShopRating();
        $colours = $this->SilverShopCardColours();
        $parts[] = 'card:' . CardPart::TEMPLATE_VERSION . ':' . md5((string) json_encode([
            $card->HasPrice ? $card->Price->getValue() : null,
            $card->IsFrom,
            $card->OldPrice?->getValue(),
            $card->Unit,
            $card->Action,
            $card->Badge?->Type,
            $card->Badge?->Label,
            array_map(static fn (ArrayData $line): string => $line->Text, $card->Lines->toArray()),
            $this->SilverShopCardBrand(),
            $rating?->Value,
            $rating?->Count,
            $colours?->Text,
            // Settings that change the card without changing the product.
            CardPart::config()->get('max_colours'),
            CardPart::config()->get('show_button'),
        ]));
    }

    /**
     * The card shows prices in the visitor's currency: a cached card is kept for each currency.
     */
    protected function updateProductCardVariant(string &$variant, string $locale): void
    {
        $currency = Injector::inst()->get(CurrencyService::class)->getActiveCurrency();
        if ($currency !== ShopConfigExtension::get_site_currency()) {
            $variant .= '@' . $currency;
        }
    }

    private function describe(): ArrayData
    {
        $product = $this->getOwner();
        $status = ProductStatus::of($product);
        // The same price as on the product page.
        $range = $this->priceRange($product);
        $price = $range ? $range->Min : DBField::create_field('Currency', $status->sellingPrice());
        $bundle = Bundle::of($product)?->price();
        if ($bundle) {
            $price = DBField::create_field('Currency', $bundle['price']);
        }
        $hasPrice = (float) $price->getValue() > 0 || (bool) Product::config()->get('allow_zero_price');
        $canPurchase = $status->canPurchase();
        [$badge, $lines] = $hasPrice ? $this->facts($status) : [null, []];
        // A bundle's price includes what is chosen, the old one doesn't.
        $oldPrice = $hasPrice && !$bundle ? $status->oldPrice() : null;

        return ArrayData::create([
            'HasPrice' => $hasPrice,
            'Price' => $price,
            'IsFrom' => $bundle ? $bundle['price'] < $bundle['highest'] : $range && $range->HasRange,
            'OldPrice' => $oldPrice === null ? null : DBField::create_field('Currency', $oldPrice),
            'Unit' => (string) Measure::of($product)?->unit,
            'CanPurchase' => $canPurchase,
            'IsSoldOut' => $hasPrice && $status->isSoldOut(),
            'Action' => $canPurchase ? $this->action() : '',
            'Badge' => $badge,
            'Lines' => ArrayList::create($lines),
        ]);
    }

    /**
     * The badge (the first of the facts that is true) and the lines, in the order of {@see CardPart}'s facts. After the
     * badge is known the other badges aren't looked up.
     *
     * @return array{ArrayData|null, list<ArrayData>}
     */
    private function facts(ProductStatus $status): array
    {
        $badge = null;
        $lines = [];
        foreach ((array) CardPart::config()->get('facts') as $type => $as) {
            if (($as !== CardPart::BADGE || $badge) && $as !== CardPart::LINE) {
                continue;
            }
            $fact = $status->fact((string) $type);
            if (!$fact) {
                continue;
            }
            if ($as === CardPart::BADGE) {
                $badge = ArrayData::create(['Type' => $fact->Type, 'Label' => $fact->Label]);
            } else {
                $lines[] = ArrayData::create(['Type' => $fact->Type, 'Text' => $fact->Label]);
            }
        }

        return [$badge, $lines];
    }

    private function rating(Product $product): ?ArrayData
    {
        $count = CardList::reviewCount($product);
        if (!$count) {
            return null;
        }
        // The module's own average is rounded to one decimal: the same here, so card and page say the same.
        $stored = $product->hasDatabaseField('AverageRating') ? (float) $product->getField('AverageRating') : 0.0;
        $average = round($stored > 0 ? $stored : (float) $this->ask($product, 'AverageRating'), 1);
        if ($average <= 0) {
            return null;
        }
        $format = new \NumberFormatter(i18n::get_locale(), \NumberFormatter::DECIMAL);
        $format->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        return ArrayData::create([
            'Value' => (string) $format->format($average),
            'Average' => (string) $average,
            'Filled' => (int) round(min(5, $average) * 24),
            'Count' => $count,
        ]);
    }

    /**
     * Core's price range (ProductVariationsExtension::PriceRange()): the lowest and highest price of the variations
     * that have one of their own. From the variations the page or the list has already, so they aren't asked again.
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
