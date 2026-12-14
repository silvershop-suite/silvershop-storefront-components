<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\OrderItem;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Cart\CartFragments;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

class CartPartTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();

        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();

        $this->product = Product::create(['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        $this->product->write();
        $this->product->publishSingle();

        Config::modify()->set(CartPart::class, 'enabled', true);
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testFollowsTheThemes(): void
    {
        Config::modify()->set(CartPart::class, 'enabled', null);
        $this->assertFalse(CartPart::isEnabled());

        SSViewer::set_themes(['$public', CartPart::THEME, '$default']);
        $this->assertTrue(CartPart::isEnabled());

        Config::modify()->set(CartPart::class, 'enabled', false);
        $this->assertFalse(CartPart::isEnabled());
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        Config::modify()->set(CartPart::class, 'enabled', false);

        $body = (string) $this->get('mug')->getBody();
        $this->assertStringNotContainsString('silvershop-cart-settings', $body);
        $this->assertStringNotContainsString('data-silvershop-cart-add', $body);
        $this->assertSame(404, $this->get('cart/fragments')->getStatusCode());

        $answer = $this->json($this->ask('cart/add/SilverShop-Page-Product/' . $this->product->ID));
        $this->assertTrue($answer['success']);
        $this->assertArrayNotHasKey('fragments', $answer);
    }

    public function testPageLoadsThePartAndHoldsNothingAboutTheVisitor(): void
    {
        $before = (string) $this->get('mug')->getBody();
        $this->assertStringContainsString('parts/cart/client/cart.css', $before);
        $this->assertStringContainsString('parts/cart/client/cart.js', $before);
        preg_match('/id="silvershop-cart-settings">([^<]*)</', $before, $first);

        $this->ask('cart/add/SilverShop-Page-Product/' . $this->product->ID);
        preg_match('/id="silvershop-cart-settings">([^<]*)</', (string) $this->get('mug')->getBody(), $second);
        $this->assertNotEmpty($first[1]);
        $this->assertSame($first[1], $second[1]);
    }

    public function testTheScriptCanSayWhyAQuantityIsNotTaken(): void
    {
        preg_match('/id="silvershop-cart-settings">([^<]*)</', (string) $this->get('mug')->getBody(), $settings);
        $labels = json_decode(html_entity_decode($settings[1]), true, 512, JSON_THROW_ON_ERROR)['labels'];

        $this->assertSame('Choose at least {minimum}. To take it out, use the Remove button.', $labels['minimum']);
    }

    public function testStylesheetAndScriptCanBeTurnedOff(): void
    {
        Config::modify()->set(CartPart::class, 'css', false);
        Config::modify()->set(CartPart::class, 'js', false);

        $body = (string) $this->get('mug')->getBody();
        $this->assertStringNotContainsString('parts/cart/client/', $body);
        $this->assertStringNotContainsString('silvershop-cart-settings', $body);
    }

    public function testFragmentsAreNeverCachedAndOnlyHoldWhatWasAskedFor(): void
    {
        $response = $this->ask('cart/fragments', 'side');
        $answer = $this->json($response);

        $this->assertStringContainsString('no-store', (string) $response->getHeader('cache-control'));
        $this->assertSame(['side'], array_keys($answer['fragments']));
        $this->assertSame(0, $answer['count']);
        $this->assertSame([], $this->json($this->ask('cart/fragments', 'count'))['fragments']);
    }

    public function testCachedPageCanAskForTheVisitorsToken(): void
    {
        SecurityToken::enable();
        $this->assertArrayNotHasKey('token', $this->json($this->ask('cart/fragments')));

        $token = $this->json($this->ask('cart/fragments', 'token'))['token'];
        $link = 'cart/add/SilverShop-Page-Product/' . $this->product->ID . '?';

        $this->assertSame(400, $this->post($link . 'SecurityID=cached', [], $this->headers('count'))->getStatusCode());

        $query = http_build_query([$token['name'] => $token['value']]);
        $answer = $this->json($this->post($link . $query, [], $this->headers('count')));
        $this->assertTrue($answer['success']);
        $this->assertSame(1, $answer['count']);
    }

    public function testChangesAnswerWithTheUpdatedCart(): void
    {
        $item = 'SilverShop-Page-Product/' . $this->product->ID;

        $answer = $this->json($this->ask('cart/add/' . $item, 'page'));
        $this->assertSame(1, $answer['count']);
        $this->assertStringContainsString('data-silvershop-cart-line', $answer['fragments']['page']);

        $answer = $this->json($this->ask('cart/setquantity/' . $item . '?quantity=4', 'page,side'));
        $this->assertSame(4, $answer['count']);
        $this->assertStringContainsString('value="4"', $answer['fragments']['page']);
        $this->assertStringContainsString('value="4"', $answer['fragments']['side']);
        $this->assertMatchesRegularExpression('/ui-totals__row--total.*?40\.00/s', $answer['fragments']['page']);

        $answer = $this->json($this->ask('cart/remove/' . $item, 'page'));
        $this->assertSame(3, $answer['count']);

        $answer = $this->json($this->ask('cart/removeall/' . $item, 'page'));
        $this->assertSame(0, $answer['count']);
        $this->assertStringContainsString('silvershop-cart-empty', $answer['fragments']['page']);
    }

    public function testLineSoldByMeasureCountsAsOneItem(): void
    {
        OrderItem::add_extension(MeasuredLineExtension::class);
        try {
            $answer = $this->json($this->add('side'));
            $this->assertSame(1, $answer['count']);
            $this->assertStringContainsString('1 item', $answer['fragments']['side']);
        } finally {
            OrderItem::remove_extension(MeasuredLineExtension::class);
        }
    }

    public function testWithoutOurHeaderCoreAnswersAsBefore(): void
    {
        $response = $this->get('cart/add/SilverShop-Page-Product/' . $this->product->ID);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testCartFormWorksWithoutAScript(): void
    {
        $this->ask('cart/add/SilverShop-Page-Product/' . $this->product->ID);
        $item = ShoppingCart::curr()->Items()->first();

        $body = $this->json($this->ask('cart/fragments', 'page'))['fragments']['page'];
        $this->assertStringContainsString('name="Items[' . $item->ID . '][Quantity]"', $body);
        $this->assertStringContainsString('name="action_updatecart"', $body);

        $this->post('cart/CartForm', ['Items' => [$item->ID => ['Quantity' => 6]], 'action_updatecart' => 1]);
        $this->assertSame(6, (int) ShoppingCart::curr()->Items()->first()->Quantity);
    }

    public function testProductFormAnswersTheScript(): void
    {
        $this->assertStringContainsString('data-silvershop-cart-add="true"', (string) $this->get('mug')->getBody());

        $answer = $this->json($this->add('side'));
        $this->assertTrue($answer['success']);
        $this->assertSame('Mug', $answer['added']);
        $this->assertSame(2, $answer['count']);
        $this->assertStringContainsString('Mug', $answer['fragments']['side']);
    }

    public function testProductFormWithoutAScriptRedirects(): void
    {
        $this->assertSame(302, $this->post('mug/Form', ['Quantity' => 1, 'action_addtocart' => 1])->getStatusCode());
        $this->assertSame(1, (int) ShoppingCart::curr()->Items()->first()->Quantity);
    }

    public function testProductThatCannotBeBoughtIsReported(): void
    {
        $this->product->AllowPurchase = false;
        $this->product->write();
        $this->product->publishSingle();

        $answer = $this->json($this->add('side'));
        $this->assertFalse($answer['success']);
        $this->assertNotSame('', $answer['message']);
        $this->assertSame('', $answer['added']);
        $this->assertSame(0, $answer['count']);
    }

    private function add(string $parts): HTTPResponse
    {
        return $this->post('mug/Form', ['Quantity' => 2, 'action_addtocart' => 1], $this->headers($parts));
    }

    private function ask(string $url, string $parts = 'count'): HTTPResponse
    {
        return $this->get($url, null, $this->headers($parts));
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $parts): array
    {
        return [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
            CartFragments::HEADER => $parts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(HTTPResponse $response): array
    {
        $this->assertStringContainsString('application/json', (string) $response->getHeader('content-type'));

        return json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
