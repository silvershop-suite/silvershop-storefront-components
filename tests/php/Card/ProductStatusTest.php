<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use SilverShop\Currency\CurrencyService;
use SilverShop\Discounts\Extensions\SpecificPricingExtension;
use SilverShop\Discounts\Model\SpecificPrice;
use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\ModuleDataStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\Security\Group;

/**
 * The rules for what is said about a product, for the card and the product page. The prices are those of the real
 * silvershop/discounts.
 */
class ProductStatusTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $required_extensions = [
        Product::class => [StockStub::class, ModuleDataStub::class, SpecificPricingExtension::class],
        Variation::class => [StockStub::class, SpecificPricingExtension::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        StockStub::$stock = [];
        StockStub::$isUnlimited = false;
        StockStub::$inCarts = [];
        ModuleDataStub::$data = [];
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 5);
    }

    protected function tearDown(): void
    {
        StockStub::$isUnlimited = false;
        StockStub::$inCarts = [];
        parent::tearDown();
    }

    public function testNothingToSay(): void
    {
        $this->assertSame([], $this->facts($this->product()));
    }

    /**
     * @param array<string, int> $stock
     * @param list<float> $variations
     */
    #[DataProvider('stock')]
    public function testLowStock(array $stock, array $variations, ?string $text): void
    {
        StockStub::$stock = $stock;
        $this->assertSame($text, $this->text($this->product([], $variations), ProductStatus::LOW_STOCK));
    }

    /**
     * @return array<string, array{array<string, int>, list<float>, ?string}>
     */
    public static function stock(): array
    {
        return [
            'not kept' => [[], [], null],
            'plenty' => [['mug' => 6], [], null],
            'few' => [['mug' => 5], [], 'Only 5 left'],
            'one' => [['mug' => 1], [], 'Only 1 left'],
            'none' => [['mug' => 0], [], null],
            'few of all variations together' => [['v0' => 2, 'v1' => 1, 'v2' => 0], [10, 10, 10], 'Only 3 left'],
            'variations not all kept' => [['v0' => 2], [10, 10], null],
            'plenty of variations together' => [['v0' => 3, 'v1' => 3], [10, 10], null],
        ];
    }

    public function testWhatIsInOtherCartsIsNotLeft(): void
    {
        StockStub::$stock = ['mug' => 8];
        StockStub::$inCarts = ['mug' => 5];
        $this->assertSame('Only 3 left', $this->text($this->product(), ProductStatus::LOW_STOCK));

        StockStub::$inCarts = ['mug' => 8];
        $this->assertNull($this->text($this->product(), ProductStatus::LOW_STOCK));
        $this->assertSame('Sold out', $this->text($this->product(), ProductStatus::SOLD_OUT));
    }

    public function testLowStockIsTheShopsChoice(): void
    {
        StockStub::$stock = ['mug' => 2];
        // Off until the shop sets a number, also when silvershop/stock has one for its own report.
        $default = (new ReflectionClass(CardPart::class))->getStaticPropertyValue('low_stock_threshold');
        Config::modify()->set('SilverShop\Stock\Reports\LowStockReport', 'low_stock_threshold', 5);
        Config::modify()->set(CardPart::class, 'low_stock_threshold', $default);
        $this->assertNull($this->text($this->product(), ProductStatus::LOW_STOCK));

        Config::modify()->set(CardPart::class, 'low_stock_threshold', 2);
        $this->assertSame('Only 2 left', $this->text($this->product(), ProductStatus::LOW_STOCK));

        // More can be ordered than there are.
        Config::modify()->set(
            'SilverShop\Stock\Extensions\ProductStockExtension',
            'allow_out_of_stock_purchase',
            true
        );
        $this->assertNull($this->text($this->product(), ProductStatus::LOW_STOCK));
    }

    public function testStockWithoutAnEnd(): void
    {
        StockStub::$stock = ['mug' => 2];
        StockStub::$isUnlimited = true;
        $this->assertNull($this->text($this->product(), ProductStatus::LOW_STOCK));
    }

    /**
     * @param array<string, mixed> $price
     */
    #[DataProvider('prices')]
    public function testSale(array $price, bool $isOnSale): void
    {
        DBDatetime::set_mock_now('2026-12-10 12:00:00');
        $product = $this->product();
        SpecificPrice::create($price + ['ProductID' => $product->ID])->write();

        $this->assertSame($isOnSale ? 'Sale' : null, $this->text($product, ProductStatus::SALE));
        $this->assertNull(ProductStatus::of($product)->oldPrice());
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function prices(): array
    {
        return [
            'lower' => [['Price' => 8], true],
            'percentage' => [['DiscountPercent' => 0.2], true],
            'now' => [['Price' => 8, 'StartDate' => '2020-01-01', 'EndDate' => '2099-01-01'], true],
            'higher' => [['Price' => 12], false],
            'later' => [['Price' => 8, 'StartDate' => '2099-01-01'], false],
            'over' => [['Price' => 8, 'EndDate' => '2020-01-01'], false],
        ];
    }

    public function testPriceOfACustomerGroupIsNoSale(): void
    {
        $product = $this->product();
        $group = Group::create(['Title' => 'Resellers']);
        $group->write();
        SpecificPrice::create(['Price' => 8, 'ProductID' => $product->ID, 'GroupID' => $group->ID])->write();
        $member = $this->createMemberWithPermission('ANY');
        $group->Members()->add($member);
        $this->logInAs($member);

        $this->assertSame(8.0, $product->sellingPrice());
        $this->assertNull($this->text($product, ProductStatus::SALE));
    }

    public function testSaleOfAVariation(): void
    {
        Config::modify()->set(CardPart::class, 'show_old_price', true);
        // The second sells for the product's price.
        $product = $this->product([], [12, 0]);
        $second = $product->Variations()->filter('InternalItemID', 'v1')->first();
        SpecificPrice::create(['Price' => 8, 'ProductVariationID' => $second->ID])->write();

        $this->assertSame('Sale', $this->text($product, ProductStatus::SALE));
        $this->assertNull(ProductStatus::of($product)->oldPrice());
        $this->assertSame(10.0, ProductStatus::of($second)->oldPrice());
        $first = $product->Variations()->filter('InternalItemID', 'v0')->first();
        $this->assertNull($this->text($first, ProductStatus::SALE));
        $this->assertNull(ProductStatus::of($first)->oldPrice());
    }

    /**
     * The product asks for the prices of all its variations at once: the same rules as for one.
     *
     * @param array<string, mixed> $price
     */
    #[DataProvider('prices')]
    public function testSaleOfOneOfManyVariations(array $price, bool $isOnSale): void
    {
        DBDatetime::set_mock_now('2026-12-10 12:00:00');
        $product = $this->product([], [10, 10, 10]);
        $second = $product->Variations()->filter('InternalItemID', 'v1')->first();
        SpecificPrice::create($price + ['ProductVariationID' => $second->ID])->write();

        $this->assertSame($isOnSale ? 'Sale' : null, $this->text($product, ProductStatus::SALE));
    }

    public function testPriceOfACustomerGroupIsNoSaleOfAVariation(): void
    {
        $product = $this->product([], [10, 10]);
        $group = Group::create(['Title' => 'Resellers']);
        $group->write();
        $variation = $product->Variations()->first();
        SpecificPrice::create(['Price' => 8, 'ProductVariationID' => $variation->ID, 'GroupID' => $group->ID])->write();

        $this->assertNull($this->text($product, ProductStatus::SALE));
    }

    public function testPriceOfTheProductIsNotThatOfItsVariations(): void
    {
        $product = $this->product([], [12, 15]);
        SpecificPrice::create(['Price' => 8, 'ProductID' => $product->ID])->write();
        $this->assertNull($this->text($product, ProductStatus::SALE));
    }

    public function testOldPrice(): void
    {
        Config::modify()->set(CardPart::class, 'show_old_price', true);
        $product = $this->product();
        $this->assertNull(ProductStatus::of($product)->oldPrice());

        SpecificPrice::create(['Price' => 8, 'ProductID' => $product->ID])->write();
        $product = $this->again($product);
        $this->assertSame(10.0, ProductStatus::of($product)->oldPrice());

        $variations = $this->product([], [12, 12]);
        foreach ($variations->Variations() as $variation) {
            SpecificPrice::create(['Price' => 9, 'ProductVariationID' => $variation->ID])->write();
        }
        $this->assertSame(12.0, ProductStatus::of($variations)->oldPrice());
    }

    public function testNoOldPriceInAnotherCurrency(): void
    {
        Config::modify()->set(CardPart::class, 'show_old_price', true);
        $product = $this->product();
        SpecificPrice::create(['Price' => 8, 'ProductID' => $product->ID])->write();
        $currency = $this->createMock(CurrencyService::class);
        $currency->method('getActiveCurrency')->willReturn('XTS');
        $currency->method('convert')->willReturnCallback(static fn (float $price): float => $price * 2);
        Injector::inst()->registerService($currency, CurrencyService::class);

        $this->assertNotSame('XTS', ShopConfigExtension::get_site_currency());
        $this->assertSame('Sale', $this->text($product, ProductStatus::SALE));
        $this->assertNull(ProductStatus::of($product)->oldPrice());
    }

    public function testMadeToOrder(): void
    {
        DBDatetime::set_mock_now('2026-12-10 12:00:00');
        $status = static fn (string $leadTime, ?string $date): ArrayData => ArrayData::create([
            'Label' => 'Made to order',
            'LeadTime' => $leadTime,
            'ExpectedDate' => $date === null ? null : DBField::create_field('Date', $date),
        ]);
        $cases = [
            ['', null, 'Made to order'],
            ['ships in 2 weeks', '2027-01-12', 'Made to order: ships in 2 weeks'],
            ['', '2027-01-12', 'Made to order: expected January 12, 2027'],
            ['', '2026-11-01', 'Made to order'],
        ];
        foreach ($cases as [$leadTime, $date, $text]) {
            ModuleDataStub::$data = ['ProductStatusBadge' => $status($leadTime, $date)];
            $product = $this->product();
            $this->assertSame($text, $this->text($product, ProductStatus::MADE_TO_ORDER));
            $this->assertSame('Made to order', ProductStatus::of($product)->fact(ProductStatus::MADE_TO_ORDER)->Label);
        }
    }

    public function testVariationHasTheFactsOfItsProduct(): void
    {
        ModuleDataStub::$data = ['isDigital' => true];
        $variation = $this->product([], [12])->Variations()->first();
        $this->assertSame([ProductStatus::DIGITAL => 'Digital download'], $this->facts($variation));
    }

    public function testSoldOut(): void
    {
        StockStub::$stock = ['mug' => 0];
        ModuleDataStub::$data = ['ProductStatusBadge' => ArrayData::create(['Label' => 'Made to order'])];
        $this->assertSame([ProductStatus::SOLD_OUT => 'Sold out'], $this->facts($this->product()));
    }

    /**
     * The card's badge is the first fact that is true; sold out goes before all others. The product page only takes
     * "sold out" from the card.
     */
    public function testCardHasOneBadge(): void
    {
        StockStub::$stock = ['mug' => 2];
        ModuleDataStub::$data = ['ProductStatusBadge' => ArrayData::create(['Label' => 'Made to order'])];
        $card = $this->product()->SilverShopCard();
        $this->assertSame('made-to-order', $card->Badge->Type);
        $this->assertFalse($card->IsSoldOut);

        StockStub::$stock = ['mug' => 0];
        $card = $this->product()->SilverShopCard();
        $this->assertSame('sold-out', $card->Badge->Type);
        $this->assertTrue($card->IsSoldOut);
    }

    public function testTextsInSixLanguages(): void
    {
        StockStub::$stock = ['mug' => 1];
        $texts = [
            'en_US' => 'Only 1 left',
            'nl_NL' => 'Nog 1 op voorraad',
            'de_DE' => 'Nur noch 1 auf Lager',
            'fr_FR' => 'Plus que 1 en stock',
            'it_IT' => 'Solo 1 disponibile',
            'es_ES' => 'Solo queda 1',
        ];
        foreach ($texts as $locale => $text) {
            i18n::set_locale($locale);
            $this->assertSame($text, $this->text($this->product(), ProductStatus::LOW_STOCK));
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @param list<float> $variations prices
     */
    private function product(array $fields = [], array $variations = []): Product
    {
        $product = Product::create($fields + ['Title' => 'Mug', 'BasePrice' => 10, 'InternalItemID' => 'mug']);
        $product->AllowPurchase = true;
        $product->write();
        foreach ($variations as $number => $price) {
            Variation::create(['ProductID' => $product->ID, 'Price' => $price, 'InternalItemID' => 'v' . $number])
                ->write();
        }

        return $this->again($product);
    }

    private function again(Product $product): Product
    {
        DataObject::flush_and_destroy_cache();

        return Product::get()->byID($product->ID);
    }

    private function text(Product|Variation $buyable, string $type): ?string
    {
        return ProductStatus::of($buyable)->fact($type)?->Text;
    }

    /**
     * @return array<string, string>
     */
    private function facts(Product|Variation $buyable): array
    {
        $types = [
            ProductStatus::SOLD_OUT,
            ProductStatus::MADE_TO_ORDER,
            ProductStatus::LOW_STOCK,
            ProductStatus::SALE,
            ProductStatus::PICKUP_ONLY,
            ProductStatus::DIGITAL,
        ];

        return array_filter(array_combine(
            $types,
            array_map(fn (string $type): ?string => $this->text($buyable, $type), $types)
        ));
    }
}
