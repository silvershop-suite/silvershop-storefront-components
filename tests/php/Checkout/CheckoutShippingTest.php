<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\Shipping\ShippingFrameworkModifier;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Checkout\ShippingMethodComponent;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\CountryShippingMethodStub;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The shipping method choice (silvershop/shipping) on core's one-page checkout: cards in the delivery section, the
 * method checked against the address sent with it, its cost in the total before the order is placed.
 */
class CheckoutShippingTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $extra_dataobjects = [CountryShippingMethodStub::class];

    private const CONTACT = ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com'];

    private const FIELD = 'SilverShop-StorefrontComponents-Checkout-ShippingMethodComponent_ShippingMethodID';

    private CountryShippingMethodStub $post;

    private CountryShippingMethodStub $pickup;

    private CountryShippingMethodStub $abroad;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CheckoutPart::class, 'enabled', true);
        Config::modify()->set(CheckoutPage::class, 'steps', []);
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual']);
        Config::modify()->set(Order::class, 'modifiers', [ShippingFrameworkModifier::class]);
        SSViewer::set_themes([
            '$public',
            CheckoutPart::THEME,
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);

        $this->post = $this->method(['Name' => 'Post', 'Description' => '1 to 2 working days', 'Fee' => 4.95,
            'OnlyCountry' => 'NL']);
        $this->pickup = $this->method(['Name' => 'Collect in store', 'IsPickup' => true]);
        $this->abroad = $this->method(['Name' => 'Abroad', 'Fee' => 12.5, 'OnlyCountry' => 'BE']);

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

    public function testTheOnePageFormHasTheMethodsAsCardsBeforeBilling(): void
    {
        $body = $this->page();

        $this->assertStringContainsString('name="' . self::FIELD . '"', $body);
        $shipping = strpos($body, 'silvershop-checkout-section--shipping');
        $this->assertNotFalse($shipping);
        $this->assertLessThan(strpos($body, 'silvershop-checkout-section--billing'), $shipping);
        $this->assertStringContainsString('<span class="silvershop-checkout-option__name">Post</span>', $body);
        $this->assertStringContainsString('__description">1 to 2 working days</span>', $body);
        // No country yet: every method, the pickup with its price, the others once the address is known.
        $this->assertMatchesRegularExpression('/Collect in store<\/span><span[^>]*__price">Free</', $body);
        $this->assertMatchesRegularExpression('/>Post<\/span><span[^>]*__price">Cost depends on the address</', $body);
        $this->assertStringContainsString('<dd>Calculated at checkout</dd>', $body);
        $this->assertDoesNotMatchRegularExpression('/name="' . self::FIELD . '"[^>]*checked/', $body);
    }

    public function testTheMethodsShownAreThoseForTheOrdersAddress(): void
    {
        $this->giveAddress('NL');

        $body = $this->page();
        $this->assertMatchesRegularExpression('/>Post<\/span><span[^>]*__price">[^<]*4\.95</', $body);
        $this->assertStringContainsString('>Collect in store</span>', $body);
        $this->assertStringNotContainsString('>Abroad</span>', $body);
    }

    public function testASingleMethodIsChosenRightAwaySoTheTotalHasIt(): void
    {
        $this->giveAddress('NL');
        foreach ([$this->pickup, $this->abroad] as $method) {
            $method->Enabled = false;
            $method->write();
        }

        $body = $this->page();
        $this->assertMatchesRegularExpression($this->checked($this->post->ID), $body);
        $this->assertStringNotContainsString('Calculated at checkout', $body);
        $this->assertSame($this->post->ID, (int) $this->cart()->ShippingMethodID);
        $this->assertEqualsWithDelta(14.95, (float) $this->cart()->getField('Total'), 0.001);
    }

    public function testTheChosenMethodIsSavedAndTheNewTotalShownBeforeOrdering(): void
    {
        $response = $this->send(self::CONTACT + $this->address('NL') + [
            'BillingSameAsShipping' => '1',
            'ShippingMethodID' => (string) $this->post->ID,
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $order = $this->cart();
        $this->assertSame('Cart', $order->Status, 'not placed: the customer hasn\'t seen this total');
        $this->assertSame($this->post->ID, (int) $order->ShippingMethodID);
        $this->assertEqualsWithDelta(4.95, (float) $order->ShippingTotal, 0.001);
        $this->assertSame('NL', $order->ShippingAddress()->Country);

        $body = $this->page();
        $this->assertStringContainsString('Your total has been updated for this delivery method.', $body);
        $this->assertMatchesRegularExpression('/href="[^"#]*#[^"]*ShippingMethodID"/', $body);
        $this->assertStringNotContainsString('Calculated at checkout', $body);
        $this->assertMatchesRegularExpression('/<dt>Shipping[^<]*<\/dt><dd>[^<]*4\.95<\/dd>/', $body);
        $this->assertMatchesRegularExpression($this->checked($this->post->ID), $body);
    }

    // Placing the order goes through omnipay, whose money library needs bcmath.
    #[RequiresPhpExtension('bcmath')]
    public function testPlacingTheOrderSavesTheMethodAndItsCost(): void
    {
        $values = self::CONTACT + $this->address('NL') + [
            'BillingSameAsShipping' => '1',
            'ShippingMethodID' => (string) $this->post->ID,
        ];
        $this->send($values);
        $response = $this->send($values);

        $this->assertSame(302, $response->getStatusCode());
        $order = Order::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotNull($order);
        $this->assertNotSame('Cart', $order->Status, 'the order is placed');
        $this->assertSame($this->post->ID, (int) $order->ShippingMethodID);
        $this->assertEqualsWithDelta(4.95, (float) $order->ShippingTotal, 0.001);
        $this->assertEqualsWithDelta(14.95, (float) $order->getField('Total'), 0.001);
    }

    public function testAMethodTheAddressCannotGetIsRefusedOnItsField(): void
    {
        $response = $this->send(self::CONTACT + $this->address('BE') + [
            'BillingSameAsShipping' => '1',
            'ShippingMethodID' => (string) $this->post->ID,
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $order = $this->cart();
        $this->assertSame('Cart', $order->Status);
        $this->assertSame(0, (int) $order->ShippingMethodID);

        $body = $this->page();
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="[^"#]*#[^"]*ShippingMethodID"[^>]*>This delivery method is not available for this address/',
            $body
        );
        // The options for the address that was sent.
        $this->assertStringNotContainsString('>Post</span>', $body);
        $this->assertMatchesRegularExpression('/>Abroad<\/span><span[^>]*__price">[^<]*12\.50</', $body);
    }

    public function testAPickupNeedsNoAddress(): void
    {
        $order = ShoppingCart::curr();
        $component = ShippingMethodComponent::create();

        $options = $component->options($order, Address::create());
        $this->assertSame(0.0, (float) $options->find('ID', $this->pickup->ID)->getRate());
        $this->assertNull($options->find('ID', $this->post->ID)->getRate());

        $this->assertTrue($component->choose($order, $this->pickup->ID));
        $this->assertSame($this->pickup->ID, (int) $this->cart()->ShippingMethodID);
        $this->assertFalse($component->choose($order, $this->post->ID), 'needs an address');
        $this->assertSame(0, (int) $this->cart()->ShippingMethodID);
    }

    public function testTheScriptSavesTheChoiceAndGetsTheOptionsAndSummaryForTheAddress(): void
    {
        $data = $this->formData($this->page(), $this->address('NL') + ['ShippingMethodID' => (string) $this->post->ID]);
        $response = $this->post('checkout/silvershopdelivery', $data);

        $this->assertSame(200, $response->getStatusCode());
        $answer = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertStringEndsWith('ShippingMethodID_Holder', $answer['holder']);
        $this->assertMatchesRegularExpression('/value="' . $this->post->ID . '"[^>]*checked/', $answer['field']);
        $this->assertStringNotContainsString('>Abroad</span>', $answer['field']);
        $this->assertMatchesRegularExpression('/<dt>Shipping[^<]*<\/dt><dd>[^<]*4\.95<\/dd>/', $answer['summary']);
        $this->assertStringContainsString('Delivery options updated.', $answer['message']);
        $this->assertNotEmpty($answer['seen']);
        $this->assertSame($this->post->ID, (int) $this->cart()->ShippingMethodID);

        // The order is then placed without asking again: the customer saw this total.
        $this->assertStringContainsString($answer['seen'], $this->page());
    }

    public function testNothingWhileThePartIsOff(): void
    {
        Config::modify()->set(CheckoutPart::class, 'enabled', false);

        $this->assertStringNotContainsString('ShippingMethodID', $this->page());
    }

    private function checked(int $id): string
    {
        return '/name="' . self::FIELD . '"[^>]*value="' . $id . '"[^>]*checked/';
    }

    /**
     * @param array<string, mixed> $values
     */
    private function method(array $values): CountryShippingMethodStub
    {
        $method = CountryShippingMethodStub::create($values + ['Enabled' => true]);
        $method->write();

        return $method;
    }

    private function cart(): Order
    {
        return Order::get()->filter('Status', 'Cart')->first();
    }

    private function giveAddress(string $country): void
    {
        $address = Address::create([
            'Country' => $country, 'Address' => 'Damrak 1', 'City' => 'Amsterdam', 'State' => 'NH',
        ]);
        $address->write();
        $order = $this->cart();
        $order->ShippingAddressID = $address->ID;
        $order->BillingAddressID = $address->ID;
        $order->write();
        // The cart keeps its order object between the requests of a test.
        ShoppingCart::singleton()->setCurrent($order);
    }

    /**
     * @return array<string, string>
     */
    private function address(string $country): array
    {
        $values = ['Country' => $country, 'Address' => 'Damrak 1', 'City' => 'Amsterdam', 'State' => 'NH'];
        $fields = [];
        foreach ($values as $name => $value) {
            $fields['SilverShop-Checkout-Component-ShippingAddress_' . $name] = $value;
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
     * @return array<string, string>
     */
    private function formData(string $body, array $values): array
    {
        preg_match_all('/<(?:input|select|textarea)[^>]*name="([^"]+)"/', $body, $names);
        $data = [];
        foreach ($names[1] as $name) {
            foreach ($values as $key => $value) {
                if ($name === $key || str_ends_with($name, '_' . $key)) {
                    $data[$name] = $value;
                }
            }
        }

        return $data;
    }

    /**
     * @param array<string, string> $values
     */
    private function send(array $values): HTTPResponse
    {
        $body = $this->page();
        $this->assertSame(1, preg_match('/<form[^>]*action="([^"]+)"/', $body, $form));
        preg_match('/<button[^>]*name="(action_[^"]+)"/', $body, $button);

        return $this->post(html_entity_decode($form[1]), [$button[1] => 1] + $this->formData($body, $values));
    }
}
