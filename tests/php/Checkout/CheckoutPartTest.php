<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\Step\Address;
use SilverShop\Checkout\Step\ContactDetails;
use SilverShop\Checkout\Step\PaymentMethod;
use SilverShop\Checkout\Step\Summary;
use SilverShop\Extension\SteppedCheckoutExtension;
use SilverShop\Model\Address as AddressModel;
use SilverShop\Model\Order;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\CheckoutPageController;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\FormattedAddressStub;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The checkout part on core's stepped checkout: progress, heading, back link, errors, review, the final button and a
 * notice after an unfinished payment.
 */
class CheckoutPartTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CheckoutPart::class, 'enabled', true);
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual']);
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
            'paymentmethod' => PaymentMethod::class,
            'summary' => Summary::class,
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

    public function testNothingChangesWhileThePartIsOff(): void
    {
        Config::modify()->set(CheckoutPart::class, 'enabled', false);

        $body = $this->page('checkout');
        $this->assertStringNotContainsString('silvershop-checkout-progress', $body);
        $this->assertStringNotContainsString('parts/checkout/client', $body);
    }

    public function testFirstStepShowsProgressHeadingAndBackToCart(): void
    {
        $body = $this->page('checkout');

        $this->assertStringContainsString('parts/checkout/client/checkout.css', $body);
        $this->assertStringContainsString('Step 1 of 3', $body);
        $this->assertMatchesRegularExpression('/aria-current="step">\s*<span[^>]*>Contact details/', $body);
        $this->assertStringContainsString('silvershop-checkout-form__fields', $body);
        $this->assertMatchesRegularExpression('#href="/cart/?"[^>]*>.*Back to cart#s', $body);
    }

    public function testARefusedStepListsItsErrorsWithLinks(): void
    {
        $this->send('checkout', []);

        $body = $this->page('checkout');
        $this->assertStringContainsString('Please check the following:', $body);
        // Silverstripe puts the page's own address in front of a #link (base tag); it still points at the field.
        $this->assertMatchesRegularExpression('/href="[^"#]*#[^"]*_FirstName"/', $body);
    }

    // Placing the order goes through omnipay, whose money library needs bcmath.
    #[RequiresPhpExtension('bcmath')]
    public function testAnOrderGoesThroughEveryStep(): void
    {
        $this->send('checkout', ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com']);

        $address = $this->page('checkout/shippingaddress');
        $this->assertStringContainsString('Step 2 of 3', $address);
        $this->assertMatchesRegularExpression(
            '#<a class="silvershop-checkout-progress__link" href="[^"]*contactdetails#',
            $address
        );
        $this->assertMatchesRegularExpression('#href="[^"]*contactdetails"[^>]*>.*Back to Contact details#s', $address);

        $this->send('checkout/shippingaddress', [
            'Country' => 'NL',
            'Address' => 'Damrak 1',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
        ]);

        $summary = $this->page('checkout/summary');
        $this->assertStringContainsString('Check your order', $summary);
        $this->assertStringContainsString('ada@example.com', $summary);
        $this->assertStringContainsString('Damrak 1', $summary);
        $this->assertStringContainsString('Same as the delivery address', $summary);
        $this->assertMatchesRegularExpression('/<button[^>]*>Order and pay<\/button>/', $summary);

        $response = $this->send('checkout/summary', []);
        $this->assertSame(302, $response->getStatusCode());
        $order = Order::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotNull($order);
        $this->assertNotSame('Cart', $order->Status, 'the order is placed');
    }

    public function testTheReviewUsesTheCountrysAddressLayout(): void
    {
        AddressModel::add_extension(FormattedAddressStub::class);
        try {
            $this->send('checkout', ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com']);
            $this->send('checkout/shippingaddress', [
                'Country' => 'NL',
                'Address' => 'Damrak 1',
                'City' => 'Amsterdam',
                'State' => 'NH',
                'PostalCode' => '1012 LG',
            ]);

            $this->assertStringContainsString('Damrak 1<br>1012 LG Amsterdam', $this->page('checkout/summary'));
        } finally {
            AddressModel::remove_extension(FormattedAddressStub::class);
        }
    }

    public function testAnUnfinishedPaymentShowsANotice(): void
    {
        $order = ShoppingCart::curr();
        $payment = Payment::create(['Gateway' => 'Manual', 'Status' => 'Void', 'OrderID' => $order->ID]);
        $payment->write();

        $this->assertStringContainsString('Your payment was not completed', $this->page('checkout'));
    }

    public function testShippingAndPaymentOptionsBecomeCards(): void
    {
        $form = Form::create(null, 'PaymentMethodForm', FieldList::create(
            OptionsetField::create('PaymentMethod', 'Payment', ['Manual' => 'Invoice', 'Card' => 'Card'], 'Manual')
        ), FieldList::create());
        CheckoutPageController::create()->extend('updatePaymentMethodForm', $form);

        $html = (string) $form->Fields()->dataFieldByName('PaymentMethod')->FieldHolder();
        $this->assertStringContainsString('<fieldset class="silvershop-checkout-options"', $html);
        $this->assertSame(2, substr_count($html, 'class="silvershop-checkout-option"'));
    }

    private function page(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    /**
     * Fill the form on $url: each given field by the end of its (namespaced) name, then press its button.
     *
     * @param array<string, string> $values
     */
    private function send(string $url, array $values): HTTPResponse
    {
        $body = $this->page($url);
        $this->assertSame(1, preg_match('/<form[^>]*action="([^"]+)"/', $body, $form), $url);
        preg_match_all('/<(?:input|select|textarea)[^>]*name="([^"]+)"/', $body, $names);
        preg_match('/<button[^>]*name="(action_[^"]+)"/', $body, $button);

        $data = [$button[1] => 1];
        foreach ($names[1] as $name) {
            foreach ($values as $suffix => $value) {
                if ($name === $suffix || str_ends_with($name, '_' . $suffix)) {
                    $data[$name] = $value;
                }
            }
        }

        return $this->post(html_entity_decode($form[1]), $data);
    }
}
