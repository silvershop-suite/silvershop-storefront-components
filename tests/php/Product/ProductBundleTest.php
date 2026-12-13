<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\BundleFormStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\BundleItemStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\BundleStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\DataObject;

/**
 * A bundle: what is in it, what it costs with what is chosen and separately, and its choices in the module's form.
 */
class ProductBundleTest extends ProductTestCase
{
    protected static $required_extensions = [
        Product::class => [StockStub::class, BundleStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        BundleFormStub::$sent = [];
        StockStub::$stock = ['item-red' => 0];
        $item = fn (string $name, float $price = 5): Product => $this->product([
            'Title' => ucfirst($name) . ' & co',
            'URLSegment' => $name,
            'InternalItemID' => 'item-' . $name,
            'BasePrice' => $price,
        ]);
        BundleStub::$required = [
            BundleItemStub::item(1, $item('chair', 30)),
            BundleItemStub::item(2, $item('cup'), 2),
            // Deleted from the shop.
            BundleItemStub::item(3, null),
        ];
        BundleStub::$optional = [BundleItemStub::item(4, $item('lamp', 12))];
        BundleStub::$groups = [
            BundleItemStub::group(7, 'Colour', 1, 1, [
                BundleItemStub::item(71, $item('blue')),
                BundleItemStub::item(72, $item('red')),
            ]),
            BundleItemStub::group(8, 'Something extra', 2, 3, [
                BundleItemStub::item(81, $item('tea')),
                BundleItemStub::item(82, $item('milk')),
                BundleItemStub::item(83, $item('sugar')),
                BundleItemStub::item(84, $item('honey')),
            ]),
        ];
    }

    public function testContentsAndWhatTheyCostSeparately(): void
    {
        $groups = BundleStub::$groups;
        $this->product(['InternalItemID' => 'bundle', 'BasePrice' => 35]);

        // Something still has to be chosen, so there is nothing to compare yet.
        $this->assertMatchesRegularExpression('#product-separately hidden></p>#', $this->body());
        BundleStub::$groups = [];
        $body = $this->body();
        $this->assertMatchesRegularExpression(
            '#--below-price">\s*<p[^>]+separately>Separately [^<]*40\.00</p>#',
            $body
        );
        $this->assertDoesNotMatchRegularExpression('#<(s|del)\b#', $body);
        BundleStub::$groups = $groups;
        $body = $this->body();
        $contents = $this->section($body);
        $this->assertSame(
            ['Chair & co 30.00', '2 × Cup & co 10.00', 'Blue & co', 'Red & co', 'Tea & co', 'Milk & co', 'Sugar & co',
                'Honey & co', 'Lamp & co'],
            $this->items($contents)
        );
        $this->assertStringContainsString('href="/chair"', $contents);
        $this->assertMatchesRegularExpression(
            '#<h3[^>]*>Something extra <span[^>]*>Choose 2 to 3</span></h3>#',
            $contents
        );

        // Not cheaper than one by one: nothing to say.
        Product::get()->filter('InternalItemID', 'bundle')->first()->update(['BasePrice' => 40])->publishSingle();
        BundleStub::$required = [BundleStub::$required[0]];
        $this->assertStringNotContainsString('eparately', $this->body());

        Config::modify()->merge(ProductPart::class, 'blocks', ['bundle' => false]);
        $this->assertStringNotContainsString('silvershop-product-bundle', $this->body());
    }

    /**
     * Colour: blue 5 (red is sold out, and cheaper). Something extra, 2 to 3 of: tea 3, milk 4, sugar 6, honey 9.
     */
    private function useDifferentPrices(): void
    {
        foreach (['red' => 1, 'tea' => 3, 'milk' => 4, 'sugar' => 6, 'honey' => 9] as $name => $price) {
            Product::get()->filter('URLSegment', $name)->first()->update(['BasePrice' => $price])->publishSingle();
        }
        $this->readAgain();
    }

    /**
     * New product objects, as in a request of its own.
     */
    private function readAgain(): void
    {
        DataObject::flush_and_destroy_cache();
        foreach (BundleStub::$groups as $group) {
            foreach ($group->items as $item) {
                $item->buyable = Product::get()->byID($item->buyable->ID);
            }
        }
    }

    public function testPriceIsTheLowestThatCanBeOrdered(): void
    {
        $this->useDifferentPrices();
        $product = $this->product(['InternalItemID' => 'bundle', 'BasePrice' => 35]);

        // 35 + blue 5 + tea 3 + milk 4, up to 35 + 5 + sugar 6 + honey 9 + milk 4.
        $body = $this->body();
        $this->assertSame(['From 47.00'], $this->prices($body));
        $this->assertMatchesRegularExpression('#product-price="exact" hidden#', $body);
        $this->assertStringContainsString('itemprop="lowPrice" content="47.00"', $body);
        $this->assertStringContainsString('itemprop="highPrice" content="59.00"', $body);
        // The combinations of a bundle aren't offers of their own.
        $this->assertStringNotContainsString('offerCount', $body);
        $this->assertStringContainsString('product-price-link="/mug/SilverShopBundlePrice"', $body);
        $this->assertSame(['From 47.00'], $this->prices($this->card($product)));

        // Tea runs out: the next one counts.
        StockStub::$stock['item-tea'] = 0;
        $this->readAgain();
        $this->assertSame(['From 50.00'], $this->prices($this->body()));
        $this->assertSame(['From 50.00'], $this->prices($this->card($product)));
    }

    public function testPriceWithoutAPaidChoiceThatHasToBeMade(): void
    {
        $product = $this->product(['InternalItemID' => 'bundle', 'BasePrice' => 35]);
        $items = BundleStub::$groups[1]->items;

        // Extras and a group that may be skipped aren't needed.
        BundleStub::$groups = [BundleItemStub::group(8, 'May be skipped', 0, 2, $items)];
        $body = $this->body();
        $this->assertSame(['35.00'], $this->prices($body));
        $this->assertStringContainsString('itemprop="price" content="35.00"', $body);
        $this->assertStringContainsString('SilverShopBundlePrice', $body);
        $this->assertSame(['35.00'], $this->prices($this->card($product)));

        // Whatever is chosen, it costs the same.
        BundleStub::$groups = [BundleItemStub::group(8, 'One of four', 1, 1, $items)];
        $this->assertSame(['40.00'], $this->prices($this->body()));

        BundleStub::$groups = [];
        BundleStub::$optional = [];
        $body = $this->body();
        $this->assertSame(['35.00'], $this->prices($body));
        $this->assertStringNotContainsString('SilverShopBundlePrice', $body);
    }

    /**
     * @param array<string, mixed> $chosen
     */
    #[DataProvider('choicesWithTheirPrice')]
    public function testPriceFollowsTheChoice(array $chosen, string $price, bool $isFrom, string $separately): void
    {
        $this->useDifferentPrices();
        $this->product(['InternalItemID' => 'bundle', 'BasePrice' => 35]);

        $response = $this->get('mug/SilverShopBundlePrice?' . http_build_query($chosen));
        $this->assertStringStartsWith('application/json', $response->getHeader('Content-Type'));
        $this->assertStringContainsString('no-store', $response->getHeader('Cache-Control'));
        $answer = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(
            [$price, $isFrom, $separately],
            [$this->text($answer['price']), $answer['isFrom'], $this->text($answer['separately'])]
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, string, bool, string}>
     */
    public static function choicesWithTheirPrice(): array
    {
        $blue = ['BundleGroup_7' => '71'];

        return [
            'nothing yet' => [[], '47.00', true, ''],
            'colour only' => [$blue, '47.00', true, ''],
            'one of two' => [$blue + ['BundleGroup_8' => [84 => '84']], '52.00', true, ''],
            'complete' => [$blue + ['BundleGroup_8' => [81 => '81', 84 => '84']], '52.00', false, 'Separately 57.00'],
            'one more' => [
                $blue + ['BundleGroup_8' => [81 => '81', 82 => '82', 84 => '84']],
                '56.00',
                false,
                'Separately 61.00',
            ],
            'with an extra' => [
                $blue + ['BundleGroup_8' => [81 => '81', 82 => '82'], 'BundleExtras' => [4 => '4']],
                '59.00',
                false,
                'Separately 64.00',
            ],
            'nonsense' => [
                ['BundleGroup_7' => [['x']], 'BundleGroup_8' => ['999', '4', 'x'], 'BundleExtras' => '81', 'Ot' => 4],
                '47.00',
                true,
                '',
            ],
        ];
    }

    public function testOnlyABundleAnswersWithAPrice(): void
    {
        $this->product();
        $this->assertSame(404, $this->get('mug/SilverShopBundlePrice')->getStatusCode());

        Product::get()->filter('URLSegment', 'mug')->first()->update(['InternalItemID' => 'bundle'])->publishSingle();
        DataObject::flush_and_destroy_cache();
        $this->assertSame(200, $this->get('mug/SilverShopBundlePrice')->getStatusCode());
        Config::modify()->set(ProductPart::class, 'enabled', false);
        $this->assertSame(404, $this->get('mug/SilverShopBundlePrice')->getStatusCode());
    }

    public function testSoldOutWhenThereIsNotEnoughToChoose(): void
    {
        $product = $this->product(['InternalItemID' => 'bundle']);
        StockStub::$stock += ['item-tea' => 0, 'item-milk' => 0];
        $this->readAgain();
        $this->assertStringContainsString('name="action_addtocart"', $this->body());

        StockStub::$stock['item-honey'] = 0;
        $this->readAgain();
        $body = $this->body();
        $this->assertMatchesRegularExpression('#silvershop-product-availability">Sold out</p>#', $body);
        $this->assertStringNotContainsString('name="action_addtocart"', $body);
        $this->assertMatchesRegularExpression('#silvershop-card__badge">Sold out<#', $this->card($product));

        // Not for sale isn't sold out.
        StockStub::$stock = [];
        $this->readAgain();
        foreach ([1, 2, 3] as $number) {
            BundleStub::$groups[1]->items[$number]->buyable->AllowPurchase = false;
        }
        $this->assertStringContainsString('product-availability">Can\'t be ordered online</p>', $this->body());
    }

    public function testTwoCannotBeChosenWhenThereIsOneLeft(): void
    {
        StockStub::$stock['item-lamp'] = 1;
        BundleStub::$optional = [BundleItemStub::item(4, BundleStub::$optional[0]->buyable, 2)];
        $this->product(['InternalItemID' => 'bundle']);

        $this->assertSame(['checkbox off 2 × Lamp & co – Sold out'], $this->options($this->body())['Optional extras']);
    }

    public function testAnotherProductHasNothingOfIt(): void
    {
        $this->product();

        $body = $this->body();
        $this->assertStringNotContainsString('silvershop-product-place', $body);
        $this->assertStringNotContainsString('silvershop-product-options', $body);
    }

    public function testChoicesInTheForm(): void
    {
        $this->product(['InternalItemID' => 'bundle']);

        $body = $this->body();
        $this->assertSame(
            [
                'Colour' => ['radio Blue & co (+ 5.00)', 'radio off Red & co – Sold out'],
                'Something extra' => ['checkbox Tea & co (+ 5.00)', 'checkbox Milk & co (+ 5.00)',
                    'checkbox Sugar & co (+ 5.00)', 'checkbox Honey & co (+ 5.00)'],
                'Optional extras' => ['checkbox Lamp & co (+ 12.00)'],
            ],
            $this->options($body)
        );
        $this->assertMatchesRegularExpression(
            '#product-minimum="2" data-silvershop-product-maximum="3">\s*<legend[^>]+>Something extra<#',
            $body
        );
        $this->assertStringNotContainsString('Module t', $body);
    }

    /**
     * @param array<string, mixed> $choice
     * @param array<string, string> $errors
     */
    #[DataProvider('wrongChoices')]
    public function testWrongChoiceIsRefusedAtItsGroup(array $choice, array $errors): void
    {
        $this->product(['InternalItemID' => 'bundle']);

        // With the cart part the script gets a list, never the redirect of the module.
        $answer = $this->send($choice, ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
        $messages = json_decode((string) $answer->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($errors, array_column($messages, 'message', 'fieldName'));

        $this->assertSame(302, $this->send($choice)->getStatusCode());
        $body = $this->body();
        foreach ($errors as $name => $error) {
            $this->assertMatchesRegularExpression('#id="\w+' . $name . '_error"[^>]*-error>' . $error . '</p>#', $body);
        }
        $this->assertSame(count($errors), substr_count($body, 'aria-invalid="true"'));
        $this->assertSame([], BundleFormStub::$sent);
        $this->assertNull($this->cart());
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function wrongChoices(): array
    {
        $two = ['BundleGroup_8' => [81 => 81, 82 => 82]];

        return [
            'one too few' => [
                ['BundleGroup_7' => 71, 'BundleGroup_8' => [81 => 81]],
                ['BundleGroup_8' => 'Choose 2 to 3'],
            ],
            'too many' => [
                ['BundleGroup_7' => 71, 'BundleGroup_8' => [81 => 81, 82 => 82, 83 => 83, 84 => 84]],
                ['BundleGroup_8' => 'Choose 2 to 3'],
            ],
            'nothing of what has to be chosen' => [$two, ['BundleGroup_7' => 'Choose 1']],
            'sold out' => [$two + ['BundleGroup_7' => 72], ['BundleGroup_7' => 'Not an allowed value']],
        ];
    }

    public function testChoiceIsKeptAfterAnError(): void
    {
        $this->product(['InternalItemID' => 'bundle']);
        $this->send(['BundleGroup_7' => 71, 'BundleGroup_8' => [82 => 82]]);

        $this->assertSame(2, preg_match_all('/value="(71|82)" checked/', $this->body()));
    }

    public function testRightChoiceReachesTheModule(): void
    {
        $this->product(['InternalItemID' => 'bundle']);
        $this->send(['BundleGroup_7' => 71, 'BundleGroup_8' => [81 => 81, 83 => 83], 'BundleExtras' => [4 => 4]]);

        $this->assertSame(1, $this->cart()->Items()->count());
        $this->assertEquals(71, BundleFormStub::$sent['BundleGroup_7']);
        $this->assertEquals([81 => 81, 83 => 83], BundleFormStub::$sent['BundleGroup_8']);
        $this->assertEquals([4 => 4], BundleFormStub::$sent['BundleExtras']);
    }

    public function testHowMany(): void
    {
        $items = BundleStub::$groups[1]->items;
        BundleStub::$groups = [
            BundleItemStub::group(1, 'None', 0, 0, $items),
            BundleItemStub::group(2, 'Up to', 0, 2, $items),
            BundleItemStub::group(3, 'At least', 2, 0, $items),
            BundleItemStub::group(4, 'Exactly', 2, 2, $items),
            BundleItemStub::group(5, 'Empty', 1, 1, []),
        ];
        $this->product(['InternalItemID' => 'bundle']);

        $contents = $this->section($this->body());
        preg_match_all('#<h3[^>]*>([^<]+?)\s*(?:<span[^>]*>([^<]*)</span>)?</h3>#', $contents, $titles);
        $this->assertSame(
            ['None' => '', 'Up to' => 'Choose up to 2', 'At least' => 'Choose at least 2', 'Exactly' => 'Choose 2',
                'Optional extras' => ''],
            array_combine($titles[1], $titles[2])
        );
    }

    private function card(Product $product): string
    {
        DataObject::flush_and_destroy_cache();

        return (string) Product::get()->byID($product->ID)->renderWith('SilverShop/Storefront/Card/ProductCard');
    }

    /**
     * The prices that are shown.
     *
     * @return list<string>
     */
    private function prices(string $html): array
    {
        $html = (string) preg_replace('#<div data-silvershop-product-price="exact" hidden>.*?</div>#s', '', $html);
        preg_match_all('#<p class="silvershop-ui-price.*?</p>#s', $html, $matches);

        return array_map($this->text(...), $matches[0]);
    }

    private function section(string $body): string
    {
        $this->assertSame(1, preg_match('#<section[^>]+silvershop-product-bundle".*?</section>#s', $body, $matches));

        return $matches[0];
    }

    /**
     * @return list<string>
     */
    private function items(string $html): array
    {
        preg_match_all('#<li.*?</li>#s', $html, $matches);

        return array_map($this->text(...), $matches[0]);
    }

    /**
     * @return array<string, list<string>> by the name of the group
     */
    private function options(string $html): array
    {
        $options = [];
        preg_match_all('#<fieldset class="silvershop-product-options".*?</fieldset>#s', $html, $groups);
        foreach ($groups[0] as $group) {
            preg_match('#<legend[^>]*>(.*?)</legend>#', $group, $legend);
            preg_match_all('#<label.*?type="(\w+)"(.*?)>\s*<span[^>]*>(.*?)</span>#s', $group, $rows, PREG_SET_ORDER);
            foreach ($rows as [, $type, $attributes, $name]) {
                $off = str_contains($attributes, ' disabled') ? 'off ' : '';
                $options[$legend[1]][] = $type . ' ' . $off . $this->text($name);
            }
        }

        return $options;
    }

    private function text(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace(['/\p{Sc}/u', '/[\s\x{00A0}]+/u'], ['', ' '], $text));
    }
}
