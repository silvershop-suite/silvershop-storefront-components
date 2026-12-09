<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The checkout part on core's one-page checkout: the form in sections, and "billing address same as delivery"
 * handled on the server.
 */
class CheckoutOnePageTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    private const CONTACT = ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CheckoutPart::class, 'enabled', true);
        Config::modify()->set(CheckoutPage::class, 'steps', []);
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual']);
        SSViewer::set_themes([
            '$public',
            CheckoutPart::THEME,
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);

        foreach ([CartPage::class => 'cart', CheckoutPage::class => 'checkout'] as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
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

    public function testTheFormComesInSectionsWithTheSameBillingBoxTicked(): void
    {
        $body = $this->page();

        foreach (['contact', 'delivery', 'billing'] as $section) {
            $this->assertStringContainsString('silvershop-checkout-section--' . $section, $body);
        }
        $this->assertStringNotContainsString('silvershop-checkout-progress', $body);
        $this->assertMatchesRegularExpression('/name="BillingSameAsShipping"[^>]*checked/', $body);
        $this->assertDoesNotMatchRegularExpression('/name="[^"]*BillingAddress_[^"]*"[^>]*required/', $body);
        $this->assertMatchesRegularExpression('/name="[^"]*ShippingAddress_Address"[^>]*required/', $body);
        $this->assertMatchesRegularExpression('/<button[^>]*>Order and pay<\/button>/', $body);
    }

    // Placing the order goes through omnipay, whose money library needs bcmath.
    #[RequiresPhpExtension('bcmath')]
    public function testSameBillingPlacesTheOrderWithTheDeliveryAddress(): void
    {
        $response = $this->send(self::CONTACT + $this->address('ShippingAddress') + ['BillingSameAsShipping' => '1']);

        $this->assertSame(302, $response->getStatusCode());
        $order = Order::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotNull($order);
        $this->assertNotSame('Cart', $order->Status, 'the order is placed');
        $this->assertSame('Damrak 1', $order->BillingAddress()->Address);
        $this->assertSame('Amsterdam', $order->BillingAddress()->City);
    }

    public function testADifferentBillingAddressIsChecked(): void
    {
        $this->send(self::CONTACT + $this->address('ShippingAddress'));

        $body = $this->page();
        $this->assertStringContainsString('Please check the following:', $body);
        $this->assertMatchesRegularExpression('/href="[^"#]*#[^"]*BillingAddress_Address"/', $body);
        $this->assertDoesNotMatchRegularExpression('/name="BillingSameAsShipping"[^>]*checked/', $body, 'as sent');
        $this->assertSame('Cart', Order::get()->first()->Status);
    }

    /**
     * @return array<string, string>
     */
    private function address(string $component): array
    {
        $values = ['Country' => 'NL', 'Address' => 'Damrak 1', 'City' => 'Amsterdam', 'State' => 'NH'];
        $fields = [];
        foreach ($values as $name => $value) {
            $fields['SilverShop-Checkout-Component-' . $component . '_' . $name] = $value;
        }

        return $fields;
    }

    private function page(): string
    {
        $response = $this->get('checkout');
        $this->assertSame(200, $response->getStatusCode());

        return (string) $response->getBody();
    }

    /**
     * @param array<string, string> $values field name, or the end of a namespaced one => value
     */
    private function send(array $values): HTTPResponse
    {
        $body = $this->page();
        $this->assertSame(1, preg_match('/<form[^>]*action="([^"]+)"/', $body, $form));
        preg_match_all('/<(?:input|select|textarea)[^>]*name="([^"]+)"/', $body, $names);
        preg_match('/<button[^>]*name="(action_[^"]+)"/', $body, $button);

        $data = [$button[1] => 1];
        foreach ($names[1] as $name) {
            foreach ($values as $key => $value) {
                if ($name === $key || str_ends_with($name, '_' . $key)) {
                    $data[$name] = $value;
                }
            }
        }

        return $this->post(html_entity_decode($form[1]), $data);
    }
}
