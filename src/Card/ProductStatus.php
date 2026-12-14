<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Currency\CurrencyService;
use SilverShop\Discounts\Model\SpecificPrice;
use SilverShop\Extension\ProductVariationsExtension;
use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\FieldType\DBDate;

/**
 * What there is to say about a product or variation besides its price: sold out, made to order, only a few left, on
 * sale, pickup only, digital. The rules are here once, for the product card and the product page.
 *
 * Every fact comes from the data of an optional module; without the module there is nothing to say. Nothing depends on
 * the visitor, so it can be cached. A product that isn't for sale has no facts.
 */
final class ProductStatus
{
    public const SOLD_OUT = 'sold-out';

    public const MADE_TO_ORDER = 'made-to-order';

    public const LOW_STOCK = 'low-stock';

    public const SALE = 'sale';

    public const PICKUP_ONLY = 'pickup-only';

    public const DIGITAL = 'digital';

    /**
     * @var \WeakMap<Product|Variation, self>|null
     */
    private static ?\WeakMap $statuses = null;

    private ?bool $canPurchase = null;

    private ?float $sellingPrice = null;

    private ?bool $isReduced = null;

    /**
     * What silvershop/stock says, asked once: the module asks the database each time.
     */
    private ?bool $isStockSoldOut = null;

    private ?int $left = null;

    private bool $isLeftKnown = false;

    /**
     * @var array<string, ArrayData|null>
     */
    private array $facts = [];

    /**
     * @var list<Variation>|null
     */
    private ?array $variations = null;

    /**
     * Whether the variations were passed on, with their product already in them.
     */
    private bool $isPassedOn = false;

    private function __construct(private readonly Product|Variation $buyable)
    {
    }

    public static function of(Product|Variation $buyable): self
    {
        self::$statuses ??= new \WeakMap();

        return self::$statuses[$buyable] ??= new self($buyable);
    }

    /**
     * For a list: whether each is on sale, in one query for all products and one for all variations, instead of one
     * each.
     *
     * @param list<Product|Variation> $buyables
     */
    public static function prime(array $buyables): void
    {
        self::findReduced($buyables);
    }

    /**
     * One of the facts above, or null: Type, Label (a few words, for a badge) and Text (the label with its details).
     */
    public function fact(string $type): ?ArrayData
    {
        if (!array_key_exists($type, $this->facts)) {
            $this->facts[$type] = match (true) {
                $type === self::SOLD_OUT => $this->soldOut(),
                $type === self::MADE_TO_ORDER && $this->canPurchase() => $this->madeToOrder(),
                $type === self::LOW_STOCK && $this->canPurchase() => $this->lowStock(),
                // On sale first: of many variations only those on sale are asked whether they can be bought.
                $type === self::SALE && $this->isOnSale() && $this->canPurchase()
                    => $this->describe(self::SALE, _t('SilverShop\Storefront.ProductSale', 'Sale')),
                $type === self::PICKUP_ONLY && ($this->canPurchase() || $this->isSoldOut()) => $this->pickupOnly(),
                $type === self::DIGITAL && ($this->canPurchase() || $this->isSoldOut()) => $this->digital(),
                default => null,
            };
        }

        return $this->facts[$type];
    }

    public function canPurchase(): bool
    {
        return $this->canPurchase ??= $this->buyable->canPurchase()
            && $this->hasDateLeft()
            && $this->bundle()?->hasEnoughToChoose() !== false;
    }

    /**
     * What it sells for, asked once: a module may look it up each time (silvershop/discounts does, for its prices).
     */
    public function sellingPrice(): float
    {
        return $this->sellingPrice ??= (float) $this->buyable->sellingPrice();
    }

    /**
     * Whether stock (silvershop/stock) is why it can't be bought. What isn't for sale, or not now, is not sold out.
     */
    public function isSoldOut(): bool
    {
        if ($this->canPurchase()) {
            return false;
        }
        if ($this->buyable instanceof Variation) {
            return $this->isStockSoldOut();
        }
        if (!$this->buyable->AllowPurchase || !Product::config()->get('global_allow_purchase')) {
            return false;
        }
        if ($this->bundle()?->isSoldOut()) {
            return true;
        }
        foreach ($this->variations() ?: [$this->buyable] as $buyable) {
            if (!self::of($buyable)->isStockSoldOut()) {
                return false;
            }
        }

        return true;
    }

    /**
     * The variations when they were passed on ({@see self::setVariations()}), else null.
     *
     * @return list<Variation>|null
     */
    public function passedVariations(): ?array
    {
        return $this->isPassedOn ? $this->variations : null;
    }

    /**
     * What to say to who wants this many when there are fewer (silvershop/stock): how many there are. Empty when the
     * stock isn't why it is refused.
     */
    public function shortage(int $quantity): string
    {
        $left = Stock::left($this->buyable);

        return match (true) {
            $left === null || $left >= $quantity => '',
            $this->isSoldOut() => _t('SilverShop\Storefront.SoldOut', 'Sold out'),
            $this->canPurchase() => $this->textLeft($left),
            default => '',
        };
    }

    /**
     * What it costs without the reduction. Null when it isn't on sale, when the shop doesn't show old prices, in
     * another currency than the shop's own, and for a product whose variations differ.
     */
    public function oldPrice(): ?float
    {
        if (!CardPart::config()->get('show_old_price') || !$this->fact(self::SALE)) {
            return null;
        }
        $currency = Injector::inst()->get(CurrencyService::class)->getActiveCurrency();
        if ($currency !== ShopConfigExtension::get_site_currency()) {
            return null;
        }
        if ($this->variations() === []) {
            return $this->regularPrice();
        }

        $prices = [];
        foreach ($this->variations() as $variation) {
            $status = self::of($variation);
            $old = $status->oldPrice();
            $prices[$status->sellingPrice() . '/' . $old] = $old;
        }

        return count($prices) === 1 ? reset($prices) : null;
    }

    /**
     * Who has the variations already passes them on, so nothing is asked twice. Each has its product already in it.
     *
     * @param list<Variation> $variations
     */
    public function setVariations(array $variations): void
    {
        $this->variations = $variations;
        $this->isPassedOn = true;
    }

    /**
     * @return list<Variation>
     */
    private function variations(): array
    {
        if ($this->variations === null && $this->buyable instanceof Product) {
            $this->variations = match (true) {
                CourseDates::of($this->buyable) !== null => CourseDates::of($this->buyable),
                $this->buyable->hasExtension(ProductVariationsExtension::class)
                    => array_values($this->buyable->Variations()->toArray()),
                default => [],
            };
            foreach ($this->variations as $variation) {
                // Without this each variation looks its product up again, for its price.
                $variation->setComponent('Product', $this->buyable);
            }
        }

        return $this->variations ?? [];
    }

    private function isStockSoldOut(): bool
    {
        return $this->isStockSoldOut ??= Stock::isSoldOut($this->buyable);
    }

    private function left(): ?int
    {
        if (!$this->isLeftKnown) {
            $this->left = Stock::left($this->buyable);
            $this->isLeftKnown = true;
        }

        return $this->left;
    }

    /**
     * For a course: whether one of the dates to come can be booked. Core also counts the ones that have been.
     */
    private function hasDateLeft(): bool
    {
        if (!$this->buyable instanceof Product || CourseDates::of($this->buyable) === null) {
            return true;
        }
        foreach ($this->variations() as $date) {
            if (self::of($date)->canPurchase()) {
                return true;
            }
        }

        return false;
    }

    private function bundle(): ?Bundle
    {
        return $this->buyable instanceof Product ? Bundle::of($this->buyable) : null;
    }

    private function soldOut(): ?ArrayData
    {
        return $this->isSoldOut()
            ? $this->describe(self::SOLD_OUT, _t('SilverShop\Storefront.SoldOut', 'Sold out'))
            : null;
    }

    /**
     * silvershop-suite/product-status, in the shop's own words.
     */
    private function madeToOrder(): ?ArrayData
    {
        $status = $this->ask('getProductStatusBadge');
        if (!$status) {
            return null;
        }
        $details = (string) $status->LeadTime;
        $date = $status->ExpectedDate;
        if ($details === '' && $date instanceof DBDate && $date->InFuture()) {
            $details = _t('SilverShop\Storefront.ProductExpected', 'expected {date}', ['date' => $date->Long()]);
        }

        return $this->describe(self::MADE_TO_ORDER, (string) $status->Label, $details);
    }

    /**
     * silvershop/stock. Not for what is made to order or downloaded: that doesn't run out.
     */
    private function lowStock(): ?ArrayData
    {
        $threshold = (int) CardPart::config()->get('low_stock_threshold');
        if ($threshold <= 0 || $this->fact(self::MADE_TO_ORDER) || $this->fact(self::DIGITAL)) {
            return null;
        }
        $left = 0;
        foreach ($this->variations() ?: [$this->buyable] as $buyable) {
            $number = self::of($buyable)->left();
            if ($number === null) {
                return null;
            }
            $left += $number;
        }

        return $left < 1 || $left > $threshold ? null : $this->describe(self::LOW_STOCK, $this->textLeft($left));
    }

    private function textLeft(int $left): string
    {
        return CourseDates::isOne($this->buyable) ? _t(
            'SilverShop\Storefront.ProductPlacesLeft',
            'Only {count} place left|Only {count} places left',
            ['count' => $left]
        ) : _t(
            'SilverShop\Storefront.ProductLowStock',
            'Only {count} left|Only {count} left',
            ['count' => $left]
        );
    }

    /**
     * It has a lower price, or one of its variations that can be bought has.
     */
    private function isOnSale(): bool
    {
        if ($this->variations() === []) {
            return $this->isReduced();
        }
        self::findReduced($this->variations());
        foreach ($this->variations() as $variation) {
            if (self::of($variation)->fact(self::SALE)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A lower price for everybody now (silvershop/discounts with its specific prices). Not discounts' own IsReduced():
     * that also counts the price of one customer group and another currency, and misses a variation without a price of
     * its own.
     */
    private function isReduced(): bool
    {
        if ($this->isReduced !== null) {
            return $this->isReduced;
        }
        if (!$this->buyable->hasMethod('SpecificPrices')) {
            return $this->isReduced = false;
        }
        /** @var DataList<SpecificPrice> $prices */
        $prices = $this->ask('SpecificPrices');

        return $this->isReduced = SpecificPrice::filter(
            $prices->filter('Price:LessThan', $this->regularPrice())
        )->exists();
    }

    /**
     * {@see self::isReduced()} for many products and variations at once: one query for each of the two kinds instead of
     * one each.
     *
     * @param list<Product|Variation> $buyables
     */
    private static function findReduced(array $buyables): void
    {
        $statuses = [];
        foreach ($buyables as $buyable) {
            $status = self::of($buyable);
            if ($status->isReduced === null && $buyable->hasMethod('SpecificPrices') && $buyable->isInDB()) {
                $field = $buyable instanceof Variation ? 'ProductVariationID' : 'ProductID';
                $statuses[$field][(int) $buyable->ID] = $status;
            }
        }
        foreach ($statuses as $field => $byID) {
            if (count($byID) < 2) {
                continue;
            }
            $lowest = [];
            /** @var DataList<SpecificPrice> $prices */
            $prices = SpecificPrice::get()->filter($field, array_keys($byID));
            foreach (SpecificPrice::filter($prices) as $price) {
                $id = (int) $price->getField($field);
                $lowest[$id] = min($lowest[$id] ?? INF, (float) $price->Price);
            }
            foreach ($byID as $id => $status) {
                $status->isReduced = isset($lowest[$id]) && $lowest[$id] < $status->regularPrice();
            }
        }
    }

    /**
     * In the shop's own currency.
     */
    private function regularPrice(): float
    {
        if ($this->buyable instanceof Product) {
            return (float) $this->buyable->BasePrice;
        }
        $price = (float) $this->buyable->Price;
        $product = $this->buyable->Product();

        return $price > 0 && !$product->PriceVariationsFromBase ? $price : (float) $product->BasePrice;
    }

    /**
     * silvershop-suite/shippability, with the shop's own reason.
     */
    private function pickupOnly(): ?ArrayData
    {
        return $this->ask('IsPickupOnly')
            ? $this->describe(
                self::PICKUP_ONLY,
                _t('SilverShop\Shippability.PickupOnly', 'In-store pickup only'),
                (string) $this->ask('getPickupOnlyReason')
            )
            : null;
    }

    /**
     * silvershop-suite/downloads.
     */
    private function digital(): ?ArrayData
    {
        return $this->ask('isDigital')
            ? $this->describe(self::DIGITAL, _t('SilverShop\Storefront.DigitalDownload', 'Digital download'))
            : null;
    }

    private function describe(string $type, string $label, string $details = ''): ArrayData
    {
        return ArrayData::create([
            'Type' => $type,
            'Label' => $label,
            'Text' => match (true) {
                $details === '' => $label,
                // A module's default text often says the same first.
                str_starts_with($details, $label) => $details,
                default => $label . ': ' . $details,
            },
        ]);
    }

    /**
     * What a method of an optional module answers, on the variation or else its product; null without that module.
     */
    private function ask(string $method): mixed
    {
        if ($this->buyable->hasMethod($method)) {
            return $this->buyable->{$method}();
        }
        $product = $this->buyable instanceof Variation ? $this->buyable->Product() : null;

        return $product?->hasMethod($method) ? $product->{$method}() : null;
    }
}
