<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card;

use SilverShop\Brands\Brand;
use SilverShop\CardCache\CachedProductCard;
use SilverShop\CardCache\ProductCardCacheExtension;
use SilverShop\Currency\CurrencyService;
use SilverShop\Discounts\Extensions\SpecificPricingExtension;
use SilverShop\Discounts\Model\SpecificPrice;
use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Model\Variation\AttributeType;
use SilverShop\Model\Variation\AttributeValue;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CardList;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Tests\Card\Stub\CardModulesStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\CardReviewStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\MeasureStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\SwatchStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\Connect\Database;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\Security\SecurityToken;

/**
 * What optional modules add to a product card, each with a stand-in: the badge and lines (stock, product-status,
 * discounts, shippability), price per unit (decimal-quantity), brand, stars and colours (brands, reviews, colors);
 * asked once for a whole list; and kept right by silvershop-suite/card-cache.
 */
class CardModulesTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [
        CardReviewStub::class,
    ];

    protected static $required_extensions = [
        Product::class => [
            StockStub::class,
            CardModulesStub::class,
            SpecificPricingExtension::class,
            MeasureStub::class,
        ],
        Variation::class => [StockStub::class, SpecificPricingExtension::class],
        AttributeValue::class => [SwatchStub::class],
    ];

    private const COLOURS = [
        'Red' => '#b3312c',
        'Blue' => '#2a4d8f',
        'Green' => '#2f6b3a',
        'Black' => '#111',
        'White' => '#ffffff',
        'Yellow' => '#e5c100',
        'Pink' => '#e58fb0',
    ];

    private ?AttributeType $colour = null;

    protected function setUp(): void
    {
        parent::setUp();
        StockStub::$stock = [];
        MeasureStub::$rules = null;
        CardModulesStub::$reviewsEnabled = true;
        SwatchStub::$colours = self::COLOURS;
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 5);
        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();
        $this->colour = null;
    }

    protected function tearDown(): void
    {
        ProductCardCacheExtension::resetRequestCache();
        MeasureStub::$rules = null;
        parent::tearDown();
    }

    public function testOneBadgeInTheOrderOfTheFacts(): void
    {
        $cases = [
            'sold-out' => ['stock' => 0, 'made' => true, 'sale' => true],
            'made-to-order' => ['stock' => 2, 'made' => true, 'sale' => true],
            'low-stock' => ['stock' => 2, 'made' => false, 'sale' => true],
            'sale' => ['stock' => 20, 'made' => false, 'sale' => true],
            '' => ['stock' => 20, 'made' => false, 'sale' => false],
        ];
        foreach ($cases as $badge => $case) {
            StockStub::$stock = ['mug' => $case['stock']];
            $product = $this->product(['MadeToOrder' => $case['made']], sale: $case['sale'] ? 8 : null);
            $this->assertSame($badge, (string) $product->SilverShopCard()->Badge?->Type, $badge);

            $html = $this->render($product);
            $this->assertSame($badge === '' ? 0 : 1, substr_count($html, 'silvershop-card__badge'), $badge);
            if ($badge !== '') {
                $this->assertStringContainsString('silvershop-ui-badge--' . $badge, $html);
                $this->assertStringContainsString('silvershop-card--' . $badge, $html);
            }
        }
        StockStub::$stock = ['mug' => 2];
        $this->assertStringContainsString('>Only 2 left</p>', $this->render($this->product()));
    }

    public function testASiteSaysWhatIsABadgeOrALine(): void
    {
        Config::modify()->merge(CardPart::class, 'facts', [
            ProductStatus::MADE_TO_ORDER => CardPart::LINE,
            ProductStatus::SALE => false,
        ]);
        StockStub::$stock = ['mug' => 20];
        $product = $this->product(['MadeToOrder' => true, 'PickupOnly' => true], sale: 8);
        $card = $product->SilverShopCard();

        $this->assertNull($card->Badge);
        $this->assertSame(
            ['made-to-order' => 'Made to order', 'pickup-only' => 'In-store pickup only'],
            array_column($card->Lines->toNestedArray(), 'Text', 'Type')
        );
        $html = $this->render($product);
        $this->assertStringContainsString(
            '<p class="silvershop-card__line silvershop-card__line--made-to-order">Made to order</p>',
            $html
        );
        $this->assertStringNotContainsString('silvershop-card__badge', $html);
    }

    public function testPickupOnlyIsALineAndNotOnWhatIsNotForSale(): void
    {
        $html = $this->render($this->product(['PickupOnly' => true]));
        $this->assertStringContainsString(
            '<p class="silvershop-card__line silvershop-card__line--pickup-only">In-store pickup only</p>',
            $html
        );

        $this->assertStringNotContainsString(
            'silvershop-card__line',
            $this->render($this->product(['PickupOnly' => true, 'AllowPurchase' => false]))
        );
    }

    public function testOldPriceOnlyWhenTheShopShowsIt(): void
    {
        $product = $this->product(sale: 8);
        $this->assertStringContainsString('Sale', $this->render($product));
        $this->assertStringNotContainsString('<s ', $this->render($product));

        Config::modify()->set(CardPart::class, 'show_old_price', true);
        $html = $this->render($this->product(sale: 8));
        $this->assertMatchesRegularExpression(
            '#silvershop-ui-price--reduced.*8\.00</span>.*'
            . '<s class="silvershop-ui-price__old"><span [^>]+>Old price: </span>[^<]*10\.00</s>#s',
            $html
        );
    }

    public function testPricePerUnit(): void
    {
        MeasureStub::$rules = ['unit' => 'kg', 'precision' => 2, 'step' => 0.1, 'min' => 0.5, 'max' => null];
        $this->assertMatchesRegularExpression(
            '#10\.00</span>\s*<span class="silvershop-ui-price__unit">/ kg</span>#',
            $this->render($this->product())
        );
    }

    public function testBrandStarsAndColours(): void
    {
        i18n::set_locale('en_US');
        $product = $this->product(['Title' => 'Mug'], brand: 'Atelier <Noord>', ratings: [4, 5, false]);
        $product->Colours()->add($this->value('Red'));
        $product->Colours()->add($this->value('Blue'));
        $product = $this->again($product);

        $html = $this->render($product);
        $this->assertMatchesRegularExpression(
            '#<p class="silvershop-card__brand">Atelier &lt;Noord&gt;</p>\s*<h3 class="silvershop-card__title">#',
            $html
        );
        $this->assertStringContainsString('<svg width="108" height="24">', $html);
        $this->assertStringContainsString('<span class="silvershop-ui-hidden-text">Rated 4.5 out of 5</span>', $html);
        $this->assertMatchesRegularExpression(
            '#aria-hidden="true">\(2\)</span>\s*<span class="silvershop-ui-hidden-text">2 reviews</span>#',
            $html
        );
        $this->assertStringNotContainsString('silvershop-ui-rating__value', $html);
        $this->assertStringContainsString('<span class="silvershop-ui-hidden-text">Colours: Red, Blue</span>', $html);
        $this->assertSame(2, substr_count($html, '<svg class="silvershop-ui-swatch"'));
        $this->assertStringContainsString('fill="#b3312c"', $html);
    }

    public function testNothingWithoutTheModulesData(): void
    {
        $html = $this->render($this->product(ratings: [3 => false]));

        foreach (['silvershop-card__brand', 'silvershop-card__rating', 'silvershop-card__colours'] as $class) {
            $this->assertStringNotContainsString($class, $html);
        }
        $this->assertStringContainsString('<div class="silvershop-card__details">', $html, 'the row is there');

        CardModulesStub::$reviewsEnabled = false;
        $this->assertNull($this->product(ratings: [5])->SilverShopRating());
    }

    public function testColoursOfTheVariationsComeFirst(): void
    {
        $product = $this->product();
        $product->Colours()->add($this->value('Green'));
        $size = AttributeType::create(['Name' => 'Size', 'Label' => 'Size']);
        $size->write();
        $small = AttributeValue::create(['Value' => 'Small', 'TypeID' => $size->ID]);
        $small->write();
        foreach (['Blue', 'Red', 'Blue'] as $number => $name) {
            $variation = Variation::create(['ProductID' => $product->ID, 'Price' => 10]);
            $variation->InternalItemID = 'v' . $number;
            $variation->write();
            $variation->AttributeValues()->add($this->value($name));
            $variation->AttributeValues()->add($small);
        }

        // In the order of the values, each once, sizes left out.
        $colours = $this->again($product)->SilverShopCardColours();
        $this->assertSame(['Red', 'Blue'], array_column($colours->List->toNestedArray(), 'Name'));
        $this->assertSame(0, $colours->More);

        Config::modify()->set(CardPart::class, 'max_colours', 3);
        $other = $this->product(['Title' => 'Scarf']);
        foreach (array_keys(self::COLOURS) as $name) {
            $other->Colours()->add($this->value($name));
        }
        $html = $this->render($this->again($other));
        $this->assertSame(3, substr_count($html, '<svg class="silvershop-ui-swatch"'));
        $this->assertStringContainsString(
            '<span class="silvershop-card__more-colours" aria-hidden="true">+4</span>',
            $html
        );
        $this->assertStringContainsString('Colours: Red, Blue, Green, Black, White, Yellow, Pink', $html);
    }

    public function testStoredAverageUnlessItIsNotKeptYet(): void
    {
        $product = $this->product(ratings: [4, 4, 5]);
        $this->assertSame('4.3', $product->SilverShopRating()->Average);

        // The module keeps it for sorting; the card reads it from there.
        $this->setLive($product, 'AverageRating', 3.25);
        $product = $this->again($product);
        $this->assertSame('3.3', $product->SilverShopRating()->Average);
        $this->assertSame(3, $product->SilverShopRating()->Count);

        // Not kept yet (before the module's task ran): asked.
        $this->setLive($product, 'AverageRating', 0);
        $this->assertSame('4.3', $this->again($product)->SilverShopRating()->Average);
    }

    public function testAListAsksOnceForAllCards(): void
    {
        $counts = [];
        foreach ([3, 9] as $number) {
            for ($i = 0; $i < $number; $i++) {
                $product = $this->product(
                    ['Title' => 'P' . $i, 'URLSegment' => 'p' . $number . '-' . $i],
                    brand: 'B' . ($i % 2),
                    ratings: [4],
                    sale: $i % 2 ? 8 : null
                );
                $product->Colours()->add($this->value($i % 2 ? 'Red' : 'Blue'));
                $variation = Variation::create(['ProductID' => $product->ID, 'Price' => 10 + $i]);
                $variation->write();
                $variation->AttributeValues()->add($this->value('Green'));
                $variation->publishSingle();
            }
            DataObject::flush_and_destroy_cache();
            $list = null;
            $counts[$number] = $this->queries(function () use (&$list, $number): void {
                $list = CardList::of(Product::get()->filter('URLSegment:StartsWith', 'p' . $number . '-'));
            });
            $this->assertCount($number, $list);
            foreach ($list as $product) {
                ProductStatus::of($product)->canPurchase();
            }

            $this->assertSame(0, $this->queries(function () use ($list): void {
                foreach ($list as $product) {
                    $product->SilverShopCardBrand();
                    $product->SilverShopCardColours();
                    $product->SilverShopRating();
                    ProductStatus::of($product)->fact(ProductStatus::SALE);
                    ProductStatus::of($product)->passedVariations();
                }
            }), 'nothing per card');
            $colours = $list->first()->SilverShopCardColours()->List->toNestedArray();
            $this->assertSame(['Green'], array_column($colours, 'Name'));
            $this->assertSame('B0', $list->first()->SilverShopCardBrand());
        }
        $this->assertSame($counts[3], $counts[9], 'the same for 3 and for 9 cards');
        $this->assertLessThanOrEqual(10, $counts[9]);
    }

    public function testThePriceRangeComesFromTheListsVariations(): void
    {
        $product = $this->product([], variations: [15, 12, 18]);
        $list = CardList::of(Product::get()->byIDs([$product->ID]));
        $card = $list->first()->SilverShopCard();

        $this->assertTrue($card->IsFrom);
        $this->assertSame(12.0, (float) $card->Price->getValue());
        $this->assertSame('choose', $card->Action);
    }

    public function testTheGridAsksOnceForTheListAndMayBeCached(): void
    {
        $this->assertFalse(CardPart::templateSettings()->Cache, 'card-cache is off');
        $this->product(['Title' => 'Mug', 'URLSegment' => 'mug']);
        $this->product(['Title' => 'Bowl', 'URLSegment' => 'bowl']);
        Config::modify()->set(ProductCardCacheExtension::class, 'enabled', true);
        Config::modify()->set(ProductCardCacheExtension::class, 'card_template', 'Site/Card');
        $this->assertFalse(CardPart::templateSettings()->Cache, 'its template is another card');

        Config::modify()->set(ProductCardCacheExtension::class, 'card_template', CardPart::TEMPLATE);
        $this->assertTrue(CardPart::templateSettings()->Cache);
        $html = $this->grid();
        $this->assertSame(2, substr_count($html, '<li class="silvershop-card'));
        $this->assertSame(2, CachedProductCard::get()->count(), 'kept');

        // Served as kept: a mark put in the kept card shows.
        $mug = Product::get()->filter('URLSegment', 'mug')->first();
        $row = CachedProductCard::get()->filter('ProductID', $mug->ID)->first();
        $row->HTML = str_replace('silvershop-card__title', 'silvershop-card__title kept', (string) $row->HTML);
        $row->write();
        $this->assertStringContainsString('silvershop-card__title kept', $this->grid());

        // On sale now: built again.
        SpecificPrice::create(['Price' => 8, 'ProductID' => $mug->ID])->write();
        $html = $this->grid();
        $this->assertStringNotContainsString('silvershop-card__title kept', $html);
        $this->assertStringContainsString('silvershop-ui-badge--sale', $html);
    }

    public function testAKeptCardHasNoSecurityToken(): void
    {
        SecurityToken::enable();
        Config::modify()->set(ProductCardCacheExtension::class, 'enabled', true);
        Config::modify()->set(ProductCardCacheExtension::class, 'card_template', CardPart::TEMPLATE);
        $this->product();
        $token = SecurityToken::inst()->getValue();

        $this->assertStringContainsString('SecurityID=' . $token, $this->grid());
        $kept = (string) CachedProductCard::get()->first()->HTML;
        $this->assertStringNotContainsString($token, $kept);
        $this->assertStringContainsString('SecurityID=' . ProductCardCacheExtension::TOKEN_PLACEHOLDER, $kept);
        $this->assertStringContainsString('SecurityID=' . $token, $this->grid(), 'the visitor\'s own');
    }

    public function testTheFingerprintFollowsWhatTheCardShows(): void
    {
        Config::modify()->set(ProductCardCacheExtension::class, 'card_template', CardPart::TEMPLATE);
        $product = $this->product(brand: 'Acme', ratings: [4]);
        $print = fn (): string => $this->again($product)->volatileFingerprint();
        $first = $print();
        $this->assertStringContainsString('card:' . CardPart::TEMPLATE_VERSION . ':', $first);
        $this->assertSame($first, $print(), 'nothing changed');

        $changes = [
            'brand renamed' => function () use ($product): void {
                $brand = Brand::get()->byID($product->BrandID);
                $brand->Title = 'Acme & Co';
                $brand->write();
            },
            'review approved' => function () use ($product): void {
                CardReviewStub::create([
                    'Rating' => 4,
                    'Approved' => true,
                    'SubjectID' => $product->ID,
                    'SubjectClass' => Product::class,
                ])->write();
            },
            'colour added' => fn () => $product->Colours()->add($this->value('Red')),
            'made to order' => fn () => $this->setLive($product, 'MadeToOrder', 1),
            'on sale' => fn () => SpecificPrice::create(['Price' => 8, 'ProductID' => $product->ID])->write(),
            'old price shown' => fn () => Config::modify()->set(CardPart::class, 'show_old_price', true),
            'sold out' => function (): void {
                StockStub::$stock = ['mug' => 0];
            },
        ];
        $prints = [$first];
        foreach ($changes as $change => $do) {
            $do();
            $prints[$change] = $print();
            $this->assertNotContains($prints[$change], array_slice($prints, 0, -1), $change);
        }

        $old = 'SilverShop/Storefront/Includes/ProductCard';
        Config::modify()->set(ProductCardCacheExtension::class, 'card_template', $old);
        $this->assertStringNotContainsString('card:', $print(), 'another template: nothing of this card');
    }

    public function testACardIsKeptPerCurrency(): void
    {
        $this->assertStringEndsWith('@en_US', ProductCardCacheExtension::variantFor('default', 'en_US'));

        $currency = $this->createMock(CurrencyService::class);
        $currency->method('getActiveCurrency')->willReturn('XTS');
        Injector::inst()->registerService($currency, CurrencyService::class);
        $this->assertNotSame('XTS', ShopConfigExtension::get_site_currency());
        $this->assertSame('default@en_US@XTS', ProductCardCacheExtension::variantFor('default', 'en_US'));
    }

    private function grid(): string
    {
        ProductCardCacheExtension::resetRequestCache();
        DataObject::flush_and_destroy_cache();

        return (string) ArrayData::create(['Products' => Product::get()->sort('ID')])
            ->renderWith('SilverShop/Storefront/Card/ProductGrid');
    }

    private function render(Product $product): string
    {
        return (string) $product->renderWith(CardPart::TEMPLATE);
    }

    /**
     * A new product as a page that lists it gets it.
     *
     * @param array<string, mixed> $fields
     * @param array<int, int|false> $ratings each review's stars; false: not approved
     * @param list<float> $variations prices
     */
    private function product(
        array $fields = [],
        ?string $brand = null,
        array $ratings = [],
        ?float $sale = null,
        array $variations = []
    ): Product {
        $product = Product::create();
        $product->update($fields + ['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        $product->InternalItemID = 'mug';
        $product->AllowPurchase = $fields['AllowPurchase'] ?? true;
        if ($brand !== null) {
            $record = Brand::create(['Title' => $brand]);
            $record->write();
            $product->BrandID = $record->ID;
        }
        $product->write();
        foreach ($ratings as $stars) {
            CardReviewStub::create([
                'Rating' => $stars === false ? 1 : $stars,
                'Approved' => $stars !== false,
                'SubjectID' => $product->ID,
                'SubjectClass' => Product::class,
            ])->write();
        }
        if ($ratings !== []) {
            $product->recalculateAverageRating();
        }
        if ($sale !== null) {
            SpecificPrice::create(['Price' => $sale, 'ProductID' => $product->ID])->write();
        }
        foreach ($variations as $number => $price) {
            $variation = Variation::create(['ProductID' => $product->ID, 'Price' => $price]);
            $variation->InternalItemID = 'v' . $number;
            $variation->write();
            $variation->publishSingle();
        }
        $product->publishSingle();

        return $this->again($product);
    }

    private function again(Product $product): Product
    {
        DataObject::flush_and_destroy_cache();

        return Product::get()->byID($product->ID);
    }

    /**
     * As a module does: with SQL, on the draft and the live product.
     */
    private function setLive(Product $product, string $field, mixed $value): void
    {
        foreach (['SilverShop_Product', 'SilverShop_Product_Live'] as $table) {
            $sql = sprintf('UPDATE "%s" SET "%s" = ? WHERE "ID" = ?', $table, $field);
            DB::prepared_query($sql, [$value, $product->ID]);
        }
    }

    private function value(string $name): AttributeValue
    {
        if (!$this->colour) {
            $this->colour = AttributeType::create(['Name' => 'Colour', 'Label' => 'Colour']);
            $this->colour->write();
        }
        $value = AttributeValue::get()->filter(['Value' => $name, 'TypeID' => $this->colour->ID])->first();
        if (!$value) {
            $value = AttributeValue::create([
                'Value' => $name,
                'TypeID' => $this->colour->ID,
                'Sort' => array_search($name, array_keys(self::COLOURS), true) + 1,
            ]);
            $value->write();
        }

        return $value;
    }

    /**
     * How many queries the database gets, counted the way ?showqueries does.
     */
    private function queries(callable $callback): int
    {
        $database = DB::get_conn();
        $count = \Closure::bind(function (): int {
            return (int) $this->queryCount;
        }, $database, Database::class);
        $kernel = Injector::inst()->get(Kernel::class);
        $environment = $kernel->getEnvironment();
        $kernel->setEnvironment(Kernel::DEV);
        $_REQUEST['showqueries'] = 'whitelist';
        try {
            $before = $count();
            $callback();

            return $count() - $before;
        } finally {
            unset($_REQUEST['showqueries']);
            $kernel->setEnvironment($environment);
        }
    }
}
