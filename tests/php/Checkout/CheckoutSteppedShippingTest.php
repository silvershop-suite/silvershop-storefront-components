<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\Step\Address;
use SilverShop\Checkout\Step\ContactDetails;
use SilverShop\Checkout\Step\PaymentMethod;
use SilverShop\Checkout\Step\Summary;
use SilverShop\Extension\SteppedCheckoutExtension;
use SilverShop\Model\Address as AddressModel;
use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\CheckoutPageController;
use SilverShop\Page\Product;
use SilverShop\Shipping\Checkout\Step\CheckoutStepShippingMethod;
use SilverShop\Shipping\ShippingFrameworkModifier;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\CountryShippingMethodStub;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\NothingToDeliverStub;
use SilverShop\StorefrontComponents\Tests\Confirmation\Stub\OrderFulfilmentStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The delivery step of core's stepped checkout with silvershop/shipping: the summary beside it follows the chosen
 * method before "Continue", and a pick-up reads as one in the review.
 */
class CheckoutSteppedShippingTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $extra_dataobjects = [CountryShippingMethodStub::class];

    protected static $required_extensions = [
        Order::class => [OrderFulfilmentStub::class],
        OrderItem::class => [NothingToDeliverStub::class],
    ];

    private const STEPS = [
        SteppedCheckoutExtension::class,
        ContactDetails::class,
        Address::class,
        CheckoutStepShippingMethod::class,
        PaymentMethod::class,
        Summary::class,
    ];

    private CountryShippingMethodStub $post;

    private CountryShippingMethodStub $courier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        NothingToDeliverStub::$titles = [];
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CheckoutPart::class, 'enabled', true);
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual']);
        Config::modify()->set(Order::class, 'modifiers', [ShippingFrameworkModifier::class]);
        SSViewer::set_themes([
            '$public',
            CheckoutPart::THEME,
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);
        SteppedCheckoutExtension::setupSteps([
            'contactdetails' => ContactDetails::class,
            'shippingaddress' => Address::class,
            'billingaddress' => Address::class,
            'shippingmethod' => CheckoutStepShippingMethod::class,
            'paymentmethod' => PaymentMethod::class,
            'summary' => Summary::class,
        ]);

        $this->post = CountryShippingMethodStub::create(['Name' => 'Post', 'Fee' => 4.95, 'Enabled' => true]);
        $this->post->write();
        $this->courier = CountryShippingMethodStub::create(['Name' => 'Courier', 'Fee' => 9.5, 'Enabled' => true]);
        $this->courier->write();
        foreach ([CartPage::class => 'cart', CheckoutPage::class => 'checkout'] as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
        $product = Product::create(['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        $product->write();
        $product->publishSingle();
        $this->get('cart/add/SilverShop-Page-Product/' . $product->ID);
        $this->fillIn();
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        foreach (self::STEPS as $extension) {
            CheckoutPageController::remove_extension($extension);
        }
        parent::tearDown();
    }

    public function testTheSummaryFollowsTheChosenMethodBeforeContinue(): void
    {
        $body = $this->page('checkout/shippingmethod');
        $this->assertMatchesRegularExpression(
            '#<form[^>]*data-silvershop-checkout-delivery="[^"]*silvershopshipping"#',
            $body
        );
        $this->assertStringContainsString('data-silvershop-checkout-delivery-method="ShippingMethodID"', $body);

        $response = $this->post('checkout/silvershopshipping', ['ShippingMethodID' => (string) $this->courier->ID]);
        $this->assertSame(200, $response->getStatusCode());
        $answer = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertMatchesRegularExpression('/<dt>Shipping[^<]*<\/dt><dd>[^<]*9\.50<\/dd>/', $answer['summary']);
        $this->assertStringContainsString('Order summary updated. Total:', $answer['message']);
        $this->assertSame($this->courier->ID, (int) $this->cart()->ShippingMethodID);

        // Not finished before "Continue": a later step goes back to it.
        $response = $this->get('checkout/summary');
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('checkout/shippingmethod', rtrim((string) $response->getHeader('Location'), '/'));

        $this->post('checkout/ShippingMethodForm', [
            'ShippingMethodID' => (string) $this->courier->ID,
            'action_setShippingMethod' => 1,
        ]);
        $this->assertSame(200, $this->get('checkout/summary')->getStatusCode());
    }

    /**
     * The delivery step is skipped, also in the progress and by a direct link.
     */
    public function testNothingToDeliver(): void
    {
        $this->post('checkout/silvershopshipping', ['ShippingMethodID' => (string) $this->courier->ID]);
        $this->assertSame($this->courier->ID, (int) $this->cart()->ShippingMethodID);
        NothingToDeliverStub::$titles = ['Mug'];

        $response = $this->get('checkout/shippingmethod');
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('checkout/paymentmethod', rtrim((string) $response->getHeader('Location'), '/'));
        $this->assertSame(0, (int) $this->cart()->ShippingMethodID);

        $body = $this->page('checkout/shippingaddress');
        $this->assertStringContainsString('The address for the invoice.', $body);
        $this->assertStringNotContainsString('SeperateBilling', $body);
        $this->assertStringNotContainsString('checkout/shippingmethod', $body);
        $this->assertStringNotContainsString('>Delivery<', $body);

        $body = $this->page('checkout/summary');
        $this->assertStringContainsString('Billing address', $body);
        $this->assertStringContainsString('checkout/shippingaddress', $body);
        $this->assertStringNotContainsString('Delivery', $body);
        $this->assertDoesNotMatchRegularExpression('/<dt>Shipping/', $body);
    }

    public function testOnlyAMethodOfferedForTheOrderIsSaved(): void
    {
        $other = CountryShippingMethodStub::create(['Name' => 'Off', 'Fee' => 1, 'Enabled' => false]);
        $other->write();

        $this->assertSame(400, $this->post('checkout/silvershopshipping', ['ShippingMethodID' => (string) $other->ID])
            ->getStatusCode());
        $this->assertSame(400, $this->post('checkout/silvershopshipping', [])->getStatusCode());
        $this->assertNotSame($other->ID, (int) $this->cart()->ShippingMethodID);
        $this->assertSame(200, $this->get('checkout/summary')->getStatusCode(), 'nothing left unfinished');
    }

    public function testAPickUpShowsTheStoreAndTheAddressAsBillingAddress(): void
    {
        $order = $this->cart();
        $order->setField('StubPickup', true);
        $order->write();
        ShoppingCart::singleton()->setCurrent($order);

        $body = $this->page('checkout/summary');
        $this->assertStringNotContainsString('Delivery address', $body);
        $this->assertMatchesRegularExpression('#Billing address.*Damrak 1#s', $body);
        $this->assertStringNotContainsString('Same as the delivery address', $body);
        $this->assertStringContainsString('<strong>The shop</strong><br>Kerkstraat 1', $body);
    }

    private function fillIn(): void
    {
        $address = AddressModel::create([
            'FirstName' => 'Ada',
            'Surname' => 'Lovelace',
            'Country' => 'NL',
            'Address' => 'Damrak 1',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
        ]);
        $address->write();
        $order = $this->cart();
        $order->update([
            'FirstName' => 'Ada',
            'Surname' => 'Lovelace',
            'Email' => 'ada@example.com',
            'ShippingAddressID' => $address->ID,
            'BillingAddressID' => $address->ID,
            'ShippingMethodID' => $this->post->ID,
        ]);
        $order->write();
        // The cart keeps its order object between the requests of a test.
        ShoppingCart::singleton()->setCurrent($order);
    }

    private function cart(): Order
    {
        return Order::get()->filter('Status', 'Cart')->first();
    }

    private function page(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }
}
