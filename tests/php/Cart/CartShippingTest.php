<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Cart\CartFragments;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\SecurityToken;

/**
 * Before the customer chose a shipping method the amount is unknown, not zero.
 */
class CartShippingTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $extra_dataobjects = [OpenShippingModifier::class];

    protected static $required_extensions = [Order::class => [ShippingMethodExtension::class]];

    protected function setUp(): void
    {
        parent::setUp();
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CartPart::class, 'enabled', true);
        Config::modify()->set(Order::class, 'modifiers', [OpenShippingModifier::class]);

        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();

        $product = Product::create(['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        $product->write();
        $product->publishSingle();
        $this->get('cart/add/SilverShop-Page-Product/' . $product->ID);
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testShippingIsOpenUntilAMethodIsChosen(): void
    {
        Config::modify()->set(CartPart::class, 'shipping_modifiers', [OpenShippingModifier::class]);
        $this->assertStringContainsString('<dd>Calculated at checkout</dd>', $this->cart());

        $order = Order::get()->filter('Status', 'Cart')->first();
        $order->setField('ShippingMethodID', 3);
        $order->write();

        $this->assertStringNotContainsString('Calculated at checkout', $this->cart());
        $this->assertStringContainsString('4.95', $this->cart());
    }

    public function testOtherLinesAlwaysShowTheirAmount(): void
    {
        $this->assertStringContainsString('Delivery', $this->cart());
        $this->assertStringNotContainsString('Calculated at checkout', $this->cart());
    }

    private function cart(): string
    {
        $answer = $this->get('cart/fragments', null, [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
            CartFragments::HEADER => 'page',
        ]);
        $data = json_decode((string) $answer->getBody(), true, 512, JSON_THROW_ON_ERROR);

        return (string) $data['fragments']['page'];
    }
}
