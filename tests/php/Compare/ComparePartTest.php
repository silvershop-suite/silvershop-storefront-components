<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Compare;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Comparison\Model\Feature;
use SilverShop\Comparison\Model\FeatureGroup;
use SilverShop\Comparison\Model\ProductFeatureValue;
use SilverShop\Comparison\Pagetypes\ProductComparisonPage;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Compare\ComparePageExtension;
use SilverShop\StorefrontComponents\Compare\ComparePart;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\i18n\i18n;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * Products side by side: choosing them, the bar with what was chosen and the page with their features.
 */
class ComparePartTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $required_extensions = [
        Product::class => [StockStub::class],
    ];

    private const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    /**
     * @var array<string, Product>
     */
    private array $products = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        StockStub::$stock = [];
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        SSViewer::set_themes(['$public', ComparePart::THEME, ProductPart::THEME, self::PAGE, '$default']);
        // Only this part's block: after other tests the page still says it has the methods of their stand-ins.
        $blocks = ProductPart::config()->get('blocks');
        Config::modify()->set(ProductPart::class, 'blocks', ['compare' => $blocks['compare']]);
        foreach ([CartPage::class => 'cart', ProductComparisonPage::class => 'compare'] as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
        foreach (['Kite', 'Lamp', 'Socks', 'Mug', 'Plate'] as $title) {
            $this->products[$title] = $this->product($title);
        }
    }

    protected function tearDown(): void
    {
        StockStub::$stock = [];
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', ProductPart::THEME, self::PAGE, '$default']);

        $body = $this->body('kite');
        $this->assertStringNotContainsString('silvershop-compare', $body);
        $this->assertStringNotContainsString('parts/compare/client', $body);
        $this->assertSame(302, $this->get('compare/add/' . $this->products['Kite']->ID)->getStatusCode());
        $this->assertStringNotContainsString('silvershop-compare', $this->body('compare'));
        // The module's own answer, also for the part's script.
        $this->assertStringContainsString(
            'silvershop-compare-message',
            (string) $this->script('add/' . $this->products['Lamp']->ID)->getBody()
        );
    }

    public function testAtMostFourUnlessTheSiteSaysOtherwise(): void
    {
        $this->assertSame(4, ProductComparisonPage::config()->get('max_product_comparisons'));
    }

    public function testTheButtonOnTheProductPage(): void
    {
        $kite = $this->products['Kite'];
        $body = $this->body('kite');
        $this->assertStringContainsString('parts/compare/client/compare.css', $body);
        $this->assertStringContainsString('parts/compare/client/compare.js', $body);
        $this->assertStringContainsString('action="/compare/add/' . $kite->ID . '"', $body);
        $this->assertStringContainsString('aria-pressed="false" data-silvershop-compare-toggle="' . $kite->ID, $body);

        // Without the script: to the page with the product on it.
        $response = $this->get('compare/add/' . $kite->ID);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/compare', (string) $response->getHeader('Location'));
        $this->assertSame(['Kite'], $this->titles($this->body('compare')));

        $body = $this->body('kite');
        $this->assertStringContainsString('action="/compare/remove/' . $kite->ID . '"', $body);
        $this->assertStringContainsString('aria-pressed="true" data-silvershop-compare-toggle="' . $kite->ID, $body);
    }

    public function testWithoutAComparePageThereIsNoButton(): void
    {
        ProductComparisonPage::get()->first()->doArchive();

        $this->assertStringNotContainsString('silvershop-compare', $this->body('kite'));
    }

    public function testACardThatIsKeptForEverybodySaysNothingAboutTheVisitor(): void
    {
        $kite = $this->products['Kite'];
        $this->get('compare/add/' . $kite->ID);
        $this->get('compare');
        $html = (string) $kite->customise(['CardCacheBaking' => true])
            ->renderWith('SilverShop/Storefront/Compare/CompareButton');

        $this->assertStringContainsString('action="/compare/add/' . $kite->ID . '"', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
    }

    public function testTheScriptGetsThePiecesOfThePage(): void
    {
        $answer = $this->answer('add/' . $this->products['Socks']->ID);
        $this->assertSame((string) $this->products['Socks']->ID, $answer['ids']);
        $this->assertSame('Added to compare · 1 of 4', $answer['message']);
        $this->assertSame(['tray'], array_keys($answer['pieces']));
        $this->assertStringContainsString('Add one more to compare', $answer['pieces']['tray']);

        $answer = $this->answer('add/' . $this->products['Kite']->ID, 'tray,page');
        $this->assertSame($this->ids('Socks', 'Kite'), $answer['ids'], 'in the order of choosing');
        $this->assertStringContainsString('Compare 2 products', $answer['pieces']['tray']);
        $this->assertStringContainsString('2 of 4 &middot; 2 left', $answer['pieces']['tray']);
        $this->assertSame(['Socks', 'Kite'], $this->titles($answer['pieces']['page']));

        $answer = $this->answer('remove/' . $this->products['Socks']->ID);
        $this->assertSame($this->ids('Kite'), $answer['ids']);
        $this->assertSame('Removed from the comparison', $answer['message']);

        // Only asking changes nothing, and no cache keeps the answer.
        $response = $this->script('');
        $this->assertSame($this->ids('Kite'), json_decode((string) $response->getBody(), true)['ids']);
        $this->assertStringContainsString('no-store', (string) $response->getHeader('cache-control'));
    }

    public function testAFullComparisonRefusesAnother(): void
    {
        foreach (['Kite', 'Lamp', 'Socks', 'Mug'] as $title) {
            $this->assertSame('', $this->answer('add/' . $this->products[$title]->ID)['refused']);
        }

        $answer = $this->answer('add/' . $this->products['Plate']->ID);
        $this->assertSame('full', $answer['refused']);
        $this->assertSame('', $answer['message'], 'the notice says it');
        $this->assertSame($this->ids('Kite', 'Lamp', 'Socks', 'Mug'), $answer['ids']);
        $this->assertStringContainsString('role="alert"', $answer['pieces']['tray']);
        $this->assertStringContainsString('You can compare up to 4 products at a time', $answer['pieces']['tray']);

        $this->assertStringNotContainsString('role="alert"', $this->answer('')['pieces']['tray']);
        $this->assertSame('missing', $this->answer('add/99999')['refused']);
    }

    public function testAProductThatIsNoLongerThereMakesRoom(): void
    {
        foreach (['Kite', 'Lamp', 'Socks', 'Mug'] as $title) {
            $this->get('compare/add/' . $this->products[$title]->ID);
        }
        $this->products['Lamp']->doUnpublish();

        $this->assertSame(['Kite', 'Socks', 'Mug'], $this->titles($this->body('compare')));
        $answer = $this->answer('add/' . $this->products['Plate']->ID);
        $this->assertSame($this->ids('Kite', 'Socks', 'Mug', 'Plate'), $answer['ids']);
    }

    public function testWithoutALimit(): void
    {
        Config::modify()->set(ProductComparisonPage::class, 'max_product_comparisons', 0);
        foreach ($this->products as $product) {
            $answer = $this->answer('add/' . $product->ID, 'tray,page');
        }

        $this->assertSame('Added to compare · 5 products', $answer['message']);
        $this->assertCount(5, $this->titles($answer['pieces']['page']));
        $this->assertStringNotContainsString('left', strip_tags($answer['pieces']['page']));
        $this->assertStringNotContainsString(' of 0', $answer['pieces']['tray']);
    }

    public function testALinkToShareAndToStartAgain(): void
    {
        $this->get('compare/add/' . $this->products['Mug']->ID);
        $response = $this->get('compare?products=' . str_replace(',', '-', $this->ids('Socks', 'Kite')) . '-99999-x');
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/compare', (string) $response->getHeader('Location'));

        $body = $this->body('compare');
        $this->assertSame(['Socks', 'Kite'], $this->titles($body), 'those that are there, in that order');
        preg_match('#data-silvershop-compare-share="(http[^"]+)"#', $body, $link);
        $this->assertStringEndsWith(
            'compare?products=' . str_replace(',', '-', $this->ids('Socks', 'Kite')),
            $link[1]
        );

        $answer = $this->answer('?products=', 'tray,page');
        $this->assertSame('', $answer['ids']);
        $this->assertSame('Comparison cleared', $answer['message']);
        $this->assertStringContainsString('Nothing to compare yet', $answer['pieces']['page']);
        $this->assertStringContainsString('data-silvershop-compare-ids=""', $answer['pieces']['tray']);
    }

    public function testFeaturesInTheirGroups(): void
    {
        $general = $this->group('General');
        $technical = $this->group('Technical');
        $weight = ['Kite' => '1250.50', 'Lamp' => '850', 'Socks' => '850'];
        $this->feature('Colour', 'String', 1, null, ['Kite' => 'Red', 'Lamp' => 'red', 'Socks' => 'Red']);
        $this->feature('Weight', 'Number', 2, $technical, $weight, 'g');
        $this->feature('Wireless', 'Boolean', 1, $technical, ['Kite' => '1', 'Lamp' => '0', 'Socks' => null]);
        $this->feature('Material', 'String', 3, $general, ['Kite' => 'Nylon & <b>wood</b>', 'Lamp' => 'Steel']);
        foreach (['Kite', 'Lamp', 'Socks'] as $title) {
            $this->get('compare/add/' . $this->products[$title]->ID);
        }

        $body = $this->body('compare');
        $this->assertSame(
            [
                'Technical 2 of 2 differ' => [
                    'Wireless (differs)' => ['Yes', 'No', '—not applicable', ''],
                    'Weight (differs)' => ["1,250.5\u{a0}g", "850\u{a0}g", "850\u{a0}g", ''],
                ],
                'General 1 of 1 differ' => [
                    'Material (differs)' => ['Nylon & <b>wood</b>', 'Steel', '—not applicable', ''],
                ],
                'Other no differences' => ['Colour' => ['Red', 'red', 'Red', '']],
            ],
            $this->rows($body)
        );
        $this->assertStringContainsString('3 of 4 rows differ', $body);
        $this->assertSame(3, substr_count($body, 'silvershop-compare__row--differs'));
        $this->assertSame(1, substr_count($body, 'silvershop-compare__group--same'));

        Config::modify()->set(Feature::class, 'sort_features_by_group', true);
        $this->assertSame(
            ['General 1 of 1 differ', 'Technical 2 of 2 differ', 'Other no differences'],
            array_keys($this->rows($this->body('compare')))
        );

        // One product has nothing to differ from.
        $body = $this->body('compare', ['Lamp', 'Socks']);
        $this->assertStringNotContainsString('differ', strip_tags($body));
        $this->assertStringNotContainsString('type="checkbox"', $body);
    }

    public function testNumbersInTheCustomersNotation(): void
    {
        $this->feature('Length', 'Number', 1, null, ['Kite' => '1.50', 'Lamp' => 'about 2'], 'm');
        $this->get('compare/add/' . $this->products['Kite']->ID);
        $this->get('compare/add/' . $this->products['Lamp']->ID);

        $rows = i18n::with_locale('nl_NL', fn (): array => $this->rows($this->answer('', 'page')['pieces']['page']));
        $this->assertSame(["1,5\u{a0}m", 'about 2'], array_slice(current(current($rows)), 0, 2));
    }

    public function testAProductInItsColumn(): void
    {
        StockStub::$stock = ['Kite' => 5, 'Lamp' => 0];
        foreach (['Kite', 'Lamp', 'Socks'] as $title) {
            $this->get('compare/add/' . $this->products[$title]->ID);
        }

        $body = $this->body('compare');
        $this->assertSame(['Kite', 'Lamp', 'Socks'], $this->titles($body));
        preg_match_all('#<tr>(.*?)</tr>#s', (string) strstr($body, '</thead>', true), $lines);
        $cells = static fn (string $line): array => array_slice(explode('</td>', $line), 0, 3);
        [$rating, $price, $status, $action] = array_map($cells, $lines[1]);
        $this->assertStringNotContainsString('<p', $rating[0], 'no reviews');
        foreach ($price as $cell) {
            $this->assertStringContainsString('$10.00', $cell);
        }
        $this->assertStringContainsString('silvershop-compare-product__status--in-stock">In stock', $status[0]);
        $this->assertStringContainsString('silvershop-compare-product__status--sold-out">Sold out', $status[1]);
        $this->assertStringNotContainsString('silvershop-compare-product__status', $status[2], 'no stock is kept');
        $this->assertStringContainsString('Add to cart', $action[0]);
        $this->assertStringNotContainsString('Add to cart', $action[1]);
    }

    /**
     * @param list<string> $without products to remove first
     */
    private function body(string $url, array $without = []): string
    {
        foreach ($without as $title) {
            $this->get('compare/remove/' . $this->products[$title]->ID);
        }
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    private function script(string $action, string $pieces = 'tray'): HTTPResponse
    {
        $url = 'compare' . ($action === '' || $action[0] === '?' ? '' : '/') . $action;

        return $this->get(
            $url,
            null,
            ['X-Requested-With' => 'XMLHttpRequest', ComparePageExtension::HEADER => $pieces]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(string $action, string $pieces = 'tray'): array
    {
        $response = $this->script($action, $pieces);
        $this->assertSame(200, $response->getStatusCode(), $action);

        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function ids(string ...$titles): string
    {
        return implode(',', array_map(fn (string $title): int => $this->products[$title]->ID, $titles));
    }

    /**
     * @return list<string>
     */
    private function titles(string $html): array
    {
        preg_match_all('/<a class="silvershop-compare-product__link"[^>]*>([^<]+)</', $html, $matches);

        return $matches[1];
    }

    /**
     * @return array<string, array<string, list<string>>> cells by group and feature
     */
    private function rows(string $html): array
    {
        $text = static fn (string $cell): string => trim(
            (string) preg_replace('/[ \n]+/', ' ', html_entity_decode(strip_tags($cell), ENT_QUOTES | ENT_HTML5))
        );
        $groups = [];
        foreach (array_slice(explode('<tbody', $html), 1) as $group) {
            preg_match('#<button.*?</button>#s', $group, $name);
            preg_match_all('#<tr class="silvershop-compare__row.*?</tr>#s', $group, $rows);
            foreach ($rows[0] as $row) {
                preg_match('#<th.*?</th>#s', $row, $label);
                preg_match_all('#<td.*?</td>#s', $row, $cells);
                $groups[$text($name[0])][$text($label[0])] = array_map($text, $cells[0]);
            }
        }

        return $groups;
    }

    private function product(string $title): Product
    {
        $product = Product::create([
            'Title' => $title,
            'URLSegment' => strtolower($title),
            'InternalItemID' => $title,
            'BasePrice' => 10,
        ]);
        $product->write();
        $product->publishSingle();

        return $product;
    }

    private function group(string $title): FeatureGroup
    {
        $group = FeatureGroup::create(['Title' => $title]);
        $group->write();

        return $group;
    }

    /**
     * @param array<string, string|null> $values by product
     */
    private function feature(
        string $title,
        string $type,
        int $sort,
        ?FeatureGroup $group,
        array $values,
        string $unit = ''
    ): void {
        $feature = Feature::create([
            'Title' => $title,
            'ValueType' => $type,
            'Unit' => $unit,
        ]);
        $feature->write();
        $group?->Features()->add($feature, ['Sort' => $sort]);
        foreach ($values as $product => $value) {
            ProductFeatureValue::create([
                'Value' => $value,
                'FeatureID' => $feature->ID,
                'ProductID' => $this->products[$product]->ID,
            ])->write();
        }
    }
}
