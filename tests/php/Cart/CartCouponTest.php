<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Discounts\Checkout\AppliedCouponCodes;
use SilverShop\Discounts\Model\OrderCoupon;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Cart\CartFragments;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\SecurityToken;

/**
 * The coupon form of silvershop/discounts on the cart page.
 */
class CartCouponTest extends FunctionalTest
{
    protected $usesDatabase = true;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(OrderCoupon::class)) {
            $this->markTestSkipped('Needs silvershop/discounts');
        }

        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CartPart::class, 'enabled', true);

        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();

        $this->product = Product::create(['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 100]);
        $this->product->write();
        $this->product->publishSingle();

        foreach (['FIVE' => 5, 'SEVEN' => 7] as $code => $amount) {
            OrderCoupon::create([
                'Title' => $code,
                'Code' => $code,
                'Type' => 'Amount',
                'Amount' => $amount,
                'Active' => true,
                'ForItems' => true,
                'AllowStacking' => true,
            ])->write();
        }
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testEmptyCartHasNoCouponForm(): void
    {
        $this->assertStringNotContainsString('silvershop-cart-coupon', $this->page());
    }

    public function testCouponFormIsFoldedUntilItIsUsed(): void
    {
        $this->fill();
        $page = $this->page();
        $this->assertStringContainsString('name="action_applyCoupon"', $page);
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*\sopen/', $page);
    }

    public function testWrongCodeIsReportedToTheScript(): void
    {
        $this->fill();
        $response = $this->apply('NOPE', ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
        $messages = json_decode((string) $response->getBody(), true);
        $this->assertSame('Code', $messages[0]['fieldName']);
        $this->assertNotSame('', $messages[0]['message']);
        $this->assertSame([], AppliedCouponCodes::get());
    }

    public function testWrongCodeIsShownWithoutAScript(): void
    {
        $this->fill();
        $this->assertSame(302, $this->apply('NOPE')->getStatusCode());
        $page = $this->page();
        $this->assertMatchesRegularExpression('/<details[^>]*\sopen/', $page);
        $this->assertStringContainsString('aria-invalid="true"', $page);
        $this->assertDoesNotMatchRegularExpression('/data-silvershop-cart-coupon-error hidden/', $page);
    }

    public function testCodesAreAppliedAndRemovedOneByOne(): void
    {
        $this->fill();
        $this->assertSame(302, $this->apply('five')->getStatusCode());
        $this->assertSame(302, $this->apply('SEVEN')->getStatusCode());

        $page = $this->page();
        $this->assertStringContainsString('<strong>FIVE</strong>', $page);
        $this->assertStringContainsString('<strong>SEVEN</strong>', $page);
        $this->assertMatchesRegularExpression('/ui-totals__row--total.*?88\.00/s', $page);
        $this->assertMatchesRegularExpression('/summary__savings.*?12\.00/s', $page);

        $this->post('cart/CouponForm', ['RemoveCodes' => ['FIVE'], 'action_removeCoupon' => 1]);
        $page = $this->page();
        $this->assertStringNotContainsString('<strong>FIVE</strong>', $page);
        $this->assertMatchesRegularExpression('/ui-totals__row--total.*?93\.00/s', $page);

        $this->post('cart/CouponForm', ['RemoveCodes' => ['SEVEN'], 'action_removeCoupon' => 1]);
        $page = $this->page();
        $this->assertStringNotContainsString('summary__savings', $page);
        $this->assertMatchesRegularExpression('/ui-totals__row--total.*?100\.00/s', $page);
    }

    public function testNoCouponFormWhileThePartIsOff(): void
    {
        $this->fill();
        Config::modify()->set(CartPart::class, 'enabled', false);
        $this->apply('FIVE');
        $this->assertSame([], AppliedCouponCodes::get());
    }

    private function fill(): void
    {
        $this->get('cart/add/SilverShop-Page-Product/' . $this->product->ID, null, $this->headers());
    }

    /**
     * @param array<string, string> $headers
     */
    private function apply(string $code, array $headers = []): HTTPResponse
    {
        return $this->post('cart/CouponForm', ['Code' => $code, 'action_applyCoupon' => 1], $headers);
    }

    private function page(): string
    {
        $response = $this->get('cart/fragments', null, $this->headers());

        return json_decode((string) $response->getBody(), true)['fragments']['page'];
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
            CartFragments::HEADER => 'page',
        ];
    }
}
