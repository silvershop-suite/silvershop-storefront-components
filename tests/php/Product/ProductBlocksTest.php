<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Brands\Brand;
use SilverShop\Brands\BrandsPage;
use SilverShop\Discounts\Extensions\SpecificPricingExtension;
use SilverShop\Discounts\Model\SpecificPrice;
use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Variation\AttributeValue;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\ProductModulesStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\EngravingStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\ModuleDataStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\SwatchStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\VariationDataStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\ModelData;
use SilverStripe\View\SSViewer;

/**
 * The five places of the product page: the settings list, and what each module that only gives data shows there.
 */
class ProductBlocksTest extends ProductTestCase
{
    private const THEME = 'silvershop-suite/storefront-components:/tests/php/Product/theme';

    private const OWN = 'App/Product/OwnBlock';

    protected static $required_extensions = [
        Product::class => [
            StockStub::class,
            ProductModulesStub::class,
            ModuleDataStub::class,
            SpecificPricingExtension::class,
        ],
        Variation::class => [StockStub::class, VariationDataStub::class, SpecificPricingExtension::class],
        AttributeValue::class => [SwatchStub::class],
        AddProductForm::class => [EngravingStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        ModuleDataStub::$data = [];
        VariationDataStub::$pickupOnly = [];
        SwatchStub::$colours = [];
        SSViewer::set_themes(['$public', self::THEME, ProductPart::THEME, self::PAGE, '$default']);
        // Silverstripe also finds the template that stands in for this module in another test.
        $this->blocks(['reviews' => false]);
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        // A controller class remembers the methods of its products, also after the stand-ins are gone.
        (new \ReflectionProperty(ModelData::class, 'extra_methods'))->setValue(null, []);
    }

    public function testNothingIsLeftOfThePlacesWithoutBlocks(): void
    {
        $this->product();

        $body = $this->body();
        $this->assertStringNotContainsString('silvershop-product-place', $body);
        $this->assertStringNotContainsString('<h2', $body);
        $this->assertStringNotContainsString('parts/card', $body);
    }

    public function testOwnBlockInEachPlace(): void
    {
        foreach (['above-title', 'below-title', 'below-price', 'below-button', 'sections'] as $place) {
            $this->blocks(['own-' . $place => ['place' => $place, 'template' => self::OWN]]);
        }
        $this->product(['Title' => 'Mug & co', 'Content' => '<p>Text</p>']);

        $this->assertSame(
            [
                'Block own-above-title: Mug &amp; co',
                '<h1',
                'Block own-below-title: Mug &amp; co',
                'silvershop-product-images__main',
                'silvershop-product-price',
                'Block own-below-price: Mug &amp; co',
                '<form',
                'Block own-below-button: Mug &amp; co',
                // No sort: before the part's own text, which has 10.
                'Block own-sections: Mug &amp; co',
                'Product details',
            ],
            $this->order(
                '#<h1|<form|"silvershop-product-(images__main|price)|Block [^<]+|Product details(?=</h2)#'
            )
        );
    }

    public function testOrderFollowsSort(): void
    {
        $this->blocks([
            'b' => ['place' => 'sections', 'sort' => 20, 'template' => self::OWN],
            'a' => ['place' => 'sections', 'sort' => 5, 'template' => self::OWN],
            'c' => ['place' => 'sections', 'sort' => 20, 'template' => self::OWN],
            'elsewhere' => ['place' => 'no-such-place', 'template' => self::OWN],
        ]);
        $this->product(['Content' => '<p>Text</p>']);
        $this->assertSame(['Block a', 'Product details', 'Block b', 'Block c'], $this->order($this->names()));

        // A site changes one value and keeps the rest of the block.
        $this->blocks(['description' => ['sort' => 30], 'c' => ['sort' => 1]]);
        $this->assertSame(['Block c', 'Block a', 'Block b', 'Product details'], $this->order($this->names()));
    }

    /**
     * @param array<string, mixed>|false|null $block
     */
    #[DataProvider('skipped')]
    public function testSkipped(array|false|null $block): void
    {
        Config::modify()->set(ProductPart::class, 'blocks', [
            'own' => is_array($block) ? $block + ['place' => 'below-button'] : $block,
        ]);
        $this->product(['Content' => '<p>Text</p>']);

        $this->assertStringNotContainsString('silvershop-product-place', $this->body());
    }

    /**
     * @return array<string, array{array<string, mixed>|false|null}>
     */
    public static function skipped(): array
    {
        return [
            'left out' => [false],
            'left out with nothing' => [null],
            'method of a module that is not there' => [['when' => 'NoSuchMethod', 'template' => self::OWN]],
            'method without an answer' => [['when' => 'Brand', 'template' => self::OWN]],
            'number that is zero' => [['when' => 'RatingCount', 'template' => self::OWN]],
            'empty list' => [['when' => 'RelatedItems', 'template' => self::OWN]],
            'empty field' => [['when' => 'Model', 'template' => self::OWN]],
            'template of a module that is not there' => [['template' => 'SilverShop/NoSuchModule/Block']],
            'no template' => [[]],
            'template that shows nothing' => [['template' => 'App/Product/EmptyBlock']],
        ];
    }

    public function testWhenIsAFieldOrAMethod(): void
    {
        ModuleDataStub::$data = ['RatingCount' => 2];
        $this->blocks([
            'field' => ['place' => 'sections', 'when' => 'Model', 'template' => self::OWN],
            'method' => ['place' => 'sections', 'when' => 'RatingCount', 'template' => self::OWN],
        ]);
        $this->product(['Model' => 'Blue line']);

        $this->assertSame(['Block field', 'Block method'], $this->order($this->names()));
    }

    public function testMethodOfAnotherKindOfProductIsNotThere(): void
    {
        $other = new class extends ModelData {
            public function OnlyOnABundle(): bool
            {
                return true;
            }
        };
        $product = $this->product();
        $page = ProductController::create($product);
        $page->setFailover($other);
        $this->assertTrue(ProductController::create($product)->hasMethod('OnlyOnABundle'));

        $this->blocks(['own' => ['place' => 'sections', 'when' => 'OnlyOnABundle', 'template' => self::OWN]]);
        $this->assertSame([], $this->order($this->names()));
    }

    public function testBrand(): void
    {
        $brand = Brand::create(['Title' => 'Ada & co', 'URLSegment' => 'ada']);
        $brand->write();
        $this->product(['BrandID' => $brand->ID]);
        // Without a brands page a brand has no page of its own.
        $this->assertStringContainsString('<p class="silvershop-product-brand">Ada &amp; co</p>', $this->body());

        $page = BrandsPage::create(['Title' => 'Brands', 'URLSegment' => 'brands']);
        $page->write();
        $page->publishSingle();
        $this->assertMatchesRegularExpression(
            '#--above-title">\s*<p[^>]+><a[^>]+href="/brands/ada">Ada &amp; co</a></p>\s*</div>\s*<h1#',
            $this->body()
        );
    }

    public function testRating(): void
    {
        ModuleDataStub::$data = ['RatingCount' => 12, 'AverageRating' => 4.6];
        $this->product();

        $body = $this->body();
        $this->assertMatchesRegularExpression('#</h1>\s*<div[^>]+--below-title">\s*<p[^>]+product-rating#', $body);
        $this->assertStringContainsString('<svg width="110" height="24">', $body);
        $this->assertStringContainsString('Rated 4.6 out of 5', $body);
        $this->assertStringContainsString('>12 reviews</span>', $body);
        // Nothing to go to: the reviews aren't on the page.
        $this->assertStringNotContainsString('href="#reviews"', $body);

        $this->blocks(['reviews' => ['place' => 'sections', 'sort' => 50, 'template' => self::OWN]]);
        $this->assertMatchesRegularExpression('/<a[^>]+href="[^"]*#reviews"/', $this->body());

        i18n::set_locale('nl_NL');
        $this->assertStringContainsString('Beoordeeld met 4,6 van 5', $this->body());
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('noRating')]
    public function testNoStarsWithoutReviews(array $data): void
    {
        ModuleDataStub::$data = $data;
        $this->product();
        $this->assertStringNotContainsString('rating', $this->body());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function noRating(): array
    {
        return [
            'none approved' => [['RatingCount' => 0, 'AverageRating' => 0.0]],
            'reviews turned off' => [['RatingCount' => 3, 'AverageRating' => 4.0, 'ReviewsEnabled' => false]],
        ];
    }

    public function testSale(): void
    {
        $product = $this->product();
        $this->assertStringNotContainsString('badge--sale', $this->body());

        SpecificPrice::create(['Price' => 8, 'ProductID' => $product->ID])->write();
        $body = $this->body();
        $this->assertMatchesRegularExpression('#8\.00</span>.*--below-price">\s*<p[^>]+badge--sale">Sale</p>#s', $body);
        $this->assertStringNotContainsString('10.00', $body);

        Config::modify()->set(CardPart::class, 'show_old_price', true);
        $this->assertMatchesRegularExpression(
            '#<s [^>]+old-price><span[^>]+>Old price: </span><span[^>]+>[^<]*10\.00</span></s>#',
            $this->body()
        );
    }

    public function testSaleOfOneVariation(): void
    {
        Config::modify()->set(CardPart::class, 'show_old_price', true);
        $product = $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);
        $variation = $product->Variations()->filter('InternalItemID', 'M')->first();
        SpecificPrice::create(['Price' => 9, 'ProductVariationID' => $variation->ID])->write();

        $body = $this->body();
        $this->assertStringContainsString('badge--sale" data-silvershop-product-fact="sale">Sale</p>', $body);
        // Which old price is only clear after the choice.
        $this->assertMatchesRegularExpression('#<s [^>]+old-price hidden>#', $body);
        $this->assertSame(['S' => [], 'M' => ['sale' => 'Sale']], $this->variationFacts($body));
        $this->assertSame(1, preg_match_all('/&quot;oldPrice&quot;:&quot;[^&]*12\.00&quot;/', $body));
    }

    public function testFactsUnderTheButton(): void
    {
        StockStub::$stock = ['mug' => 3];
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 5);
        ModuleDataStub::$data = ['PickupOnlyReason' => 'too <big>'];
        $this->product(['InternalItemID' => 'mug']);

        $this->assertSame(
            ['Only 3 left', 'In-store pickup only: too &lt;big&gt;'],
            $this->facts($this->body())
        );
        $this->assertMatchesRegularExpression('#</form>\s*<div[^>]+--below-button">#', $this->body());

        // Nothing to run out of, or to send.
        ModuleDataStub::$data = ['isDigital' => true];
        $this->assertSame(['Digital download'], $this->facts($this->body()));
        ModuleDataStub::$data = [
            'ProductStatusBadge' => ArrayData::create(['Label' => 'Made to order', 'LeadTime' => 'ships in 2 weeks']),
        ];
        $this->assertSame(['Made to order: ships in 2 weeks'], $this->facts($this->body()));

        $this->blocks(['made-to-order' => false]);
        $this->assertStringNotContainsString('silvershop-product-fact', $this->body());
    }

    public function testNoFactsAboutWhatIsNotForSale(): void
    {
        StockStub::$stock = ['empty' => 0];
        ModuleDataStub::$data = [
            'PickupOnlyReason' => 'too big',
            'ProductStatusBadge' => ArrayData::create(['Label' => 'Made to order', 'LeadTime' => '']),
        ];
        $product = $this->product(['AllowPurchase' => false]);
        $this->assertStringNotContainsString('silvershop-product-fact', $this->body());

        // Sold out: how it would come still matters, when it would come doesn't.
        $product->update(['AllowPurchase' => true, 'InternalItemID' => 'empty'])->write();
        $product->publishSingle();
        $this->assertSame(['In-store pickup only: too big'], $this->facts($this->body()));
    }

    public function testFactsFollowTheChoice(): void
    {
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 3);
        StockStub::$stock = ['S' => 2, 'M' => 10, 'L' => 0];
        VariationDataStub::$pickupOnly = ['M'];
        ModuleDataStub::$data = ['isDigital' => false];
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12], 'L' => ['Price' => 12]]);

        $body = $this->body();
        // True for one of them: hidden until it is chosen.
        foreach (['low-stock', 'pickup-only'] as $type) {
            $this->assertStringContainsString('data-silvershop-product-fact="' . $type . '" hidden>', $body);
        }
        $this->assertSame(
            [
                'S' => ['low-stock' => 'Only 2 left'],
                'M' => ['pickup-only' => 'In-store pickup only — this item cannot be shipped.'],
                'L' => [],
            ],
            $this->variationFacts($body)
        );

        // What a site leaves out isn't in the page at all.
        $this->blocks(['low-stock' => false, 'pickup-only' => false]);
        $body = $this->body();
        $this->assertStringNotContainsString('left', $body);
        $this->assertSame(['S' => [], 'M' => [], 'L' => []], $this->variationFacts($body));
    }

    public function testFactOfTheWholeProductIsNotRepeatedPerVariation(): void
    {
        ModuleDataStub::$data = ['isDigital' => true];
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);

        $body = $this->body();
        $this->assertSame(['Digital download'], $this->facts($body));
        $this->assertStringNotContainsString('data-silvershop-product-fact=', $body);
        $this->assertSame(['S' => [], 'M' => []], $this->variationFacts($body));
    }

    public function testOnlyVariationIsKnownAtOnce(): void
    {
        VariationDataStub::$pickupOnly = ['S'];
        $this->product([], ['S' => ['Price' => 12]]);

        $this->assertSame(['In-store pickup only — this item cannot be shipped.'], $this->facts($this->body()));
    }

    public function testColoursInTheChoice(): void
    {
        SwatchStub::$colours = ['Red' => '#b3312c', 'Blue' => 'red" onload="x'];
        ModuleDataStub::$data = ['Colours' => AttributeValue::get()];
        $this->product([], ['S Red' => ['Price' => 12], 'S Blue' => ['Price' => 12]]);

        $body = $this->body();
        $this->assertMatchesRegularExpression('#<svg class="silvershop-ui-swatch"[^>]*><circle[^>]+"\#b3312c"#', $body);
        $this->assertSame(1, substr_count($body, 'silvershop-ui-swatch'));
        $this->assertStringNotContainsString('onload', $body);
        // The colours are in the form already.
        $this->assertStringNotContainsString('silvershop-product-colours', $body);
    }

    public function testColoursOfAProduct(): void
    {
        $product = $this->product();
        $this->product(['URLSegment' => 'other'], ['S Red' => [], 'S Blue' => []]);
        SwatchStub::$colours = ['Red' => '#b33'];
        ModuleDataStub::$data = ['Colours' => AttributeValue::get()->filter('Value', ['Red', 'Blue'])];

        $body = $this->body();
        $this->assertStringContainsString('>Colours</dt>', $body);
        $this->assertMatchesRegularExpression('#<dd[^>]*>\s*<svg[^>]+><circle[^>]+"\#b33"/></svg>\s*Red</dd>#', $body);
        $this->assertMatchesRegularExpression('#<dd[^>]*>Blue</dd>#', $body);

        ModuleDataStub::$data = ['Colours' => AttributeValue::get()->filter('Value', 'Red')];
        $this->assertMatchesRegularExpression('#<dt[^>]*>Colour</dt>#', $this->body($product->URLSegment));
    }

    public function testSellingPoints(): void
    {
        ModuleDataStub::$data = ['USPs' => [
            ['Title' => 'Made in <Delft>', 'Text' => 'In our own workshop'],
            ['Title' => 'Advice', 'LinkURL' => '/advice', 'OpenInNew' => true],
        ]];
        $this->product();

        $body = $this->body();
        $this->assertSame(2, substr_count($body, '<li class="silvershop-product-points__item">'));
        $this->assertMatchesRegularExpression('#Made in &lt;Delft&gt;\s*<span[^>]+>In our own workshop</span>#', $body);
        $this->assertStringContainsString('href="/advice" target="_blank" rel="noopener">Advice</a>', $body);
    }

    public function testFood(): void
    {
        ModuleDataStub::$data = ['FoodInformation' => '<section><h2 id="food-information-title">Food</h2></section>'];
        $this->product(['Content' => '<p>Text</p>']);
        $this->assertSame(['Product details</h2>', 'Food</h2>'], $this->order('#[\w ]+</h2>#'));
    }

    public function testFoodOfAVariationWithItsOwn(): void
    {
        $this->product([], [
            'S Milk' => ['Price' => 12, 'OwnFoodInformation' => true],
            'S Nuts' => ['Price' => 12, 'OwnFoodInformation' => true],
            'S Plain' => ['Price' => 12],
        ]);

        $body = $this->body();
        $summary = '#<summary[^>]*>Ingredients and allergens: S, (Milk|Nuts)</summary>#';
        $this->assertSame(2, preg_match_all($summary, $body));
        $this->assertStringContainsString('<p>In S Nuts</p>', $body);
        $this->assertStringNotContainsString('In S Plain', $body);
        preg_match_all('/ id="([^"]+)"/', $body, $ids);
        $this->assertSame(array_unique($ids[1]), $ids[1]);
    }

    public function testRelatedProductsAreCards(): void
    {
        $this->product(['Title' => 'Better mug', 'URLSegment' => 'better']);
        $this->product(['Title' => 'Saucer', 'URLSegment' => 'saucer']);
        ModuleDataStub::$data = [
            'UpSells' => Product::get()->filter('URLSegment', 'better'),
            'RelatedItems' => Product::get()->filter('URLSegment', 'saucer'),
        ];
        $this->product(['Content' => '<p>Text</p>']);

        $body = $this->body();
        $this->assertSame(
            [
                'Product details</h2>',
                'You may also like</h2>',
                'Better mug</a></h3>',
                'Related products</h2>',
                'Saucer</a></h3>',
            ],
            $this->order('#[\w ]+(</a></h3>|</h2>)#')
        );
        $this->assertStringContainsString('parts/card/client/card.css', $body);
    }

    public function testOnlyOneProductForSearchEngines(): void
    {
        $this->everything();
        $this->assertSame(1, substr_count($this->body(), 'schema.org/Product'));
    }

    /**
     * The page can be cached as a whole.
     */
    public function testPageIsTheSameForEveryVisitor(): void
    {
        $this->everything();
        $first = $this->body();

        $this->send(['Quantity' => 2]);
        // The message about adding is shown once.
        $this->body();
        $this->logInWithPermission('ADMIN');
        $this->assertSame($first, $this->body());
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        $this->everything();
        SSViewer::set_themes(['$public', self::PAGE, '$default']);

        $body = $this->body();
        foreach (['silvershop-product-place', 'silvershop-product-fact', 'rating', 'Only 3 left'] as $text) {
            $this->assertStringNotContainsString($text, $body);
        }
    }

    private function everything(): void
    {
        $this->product(['Title' => 'Saucer', 'URLSegment' => 'saucer']);
        StockStub::$stock = ['mug' => 3];
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 5);
        ModuleDataStub::$data = [
            'RatingCount' => 12,
            'AverageRating' => 4.6,
            'PickupOnlyReason' => 'too big',
            'USPs' => [['Title' => 'Made in Delft']],
            'FoodInformation' => '<h2>Food</h2>',
            'RelatedItems' => Product::get()->filter('URLSegment', 'saucer'),
        ];
        $brand = Brand::create(['Title' => 'Ada']);
        $brand->write();
        $this->product(['InternalItemID' => 'mug', 'Content' => '<p>Text</p>', 'BrandID' => $brand->ID]);
    }

    /**
     * @param array<string, mixed> $blocks
     */
    private function blocks(array $blocks): void
    {
        Config::modify()->merge(ProductPart::class, 'blocks', $blocks);
    }

    private function names(): string
    {
        return '#Block [\w-]+|Product details(?=</h2)#';
    }

    /**
     * What the page has of this, from top to bottom.
     *
     * @return list<string>
     */
    private function order(string $pattern): array
    {
        preg_match_all($pattern, $this->body(), $matches);

        return array_map(static fn (string $text): string => trim($text, '" '), $matches[0]);
    }

    /**
     * The lines that are visible when the page opens.
     *
     * @return list<string>
     */
    private function facts(string $body): array
    {
        preg_match_all(
            '#<p class="silvershop-product-fact [^>]*(?<! hidden)>.*?fact-text>([^<]*)</span>#s',
            $body,
            $matches
        );

        return $matches[1];
    }

    /**
     * @return array<string, array<string, string>> what the script gets to know, by SKU
     */
    private function variationFacts(string $body): array
    {
        preg_match('/data-silvershop-product-variations="([^"]+)"/', $body, $match);
        $data = json_decode(html_entity_decode($match[1]), true, 512, JSON_THROW_ON_ERROR);
        $facts = [];
        foreach ($data['variations'] as $variation) {
            $facts[$variation['code']] = $variation['facts'] ?? [];
        }

        return $facts;
    }
}
