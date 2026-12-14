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
use SilverShop\Model\Order;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\CheckoutPageController;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Checkout\CardFields;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\OrderModulesStub;
use SilverStripe\Control\Email\Email;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\i18n\i18n;
use SilverStripe\Omnipay\GatewayFieldsFactory;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * Core's payment page (`checkout/payment`) for a gateway that takes the card on the shop's own page (here omnipay's
 * Dummy): the checkout's frame, the part's title and labels, autofill, the expiry date as a group, the amount on the
 * button, and an order that still gets paid.
 */
class CheckoutPaymentPageTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $required_extensions = [
        Order::class => [OrderModulesStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(CheckoutPart::class, 'enabled', true);
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Dummy']);
        // omnipay counts Dummy as offsite (it can complete a purchase) unless a site says otherwise
        Config::modify()->set(GatewayInfo::class, 'Dummy', ['is_offsite' => false]);
        // a paid order sends core's receipt
        Config::modify()->set(Email::class, 'admin_email', 'shop@example.com');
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
        $steps = [
            SteppedCheckoutExtension::class,
            ContactDetails::class,
            Address::class,
            PaymentMethod::class,
            Summary::class,
        ];
        foreach ($steps as $extension) {
            CheckoutPageController::remove_extension($extension);
        }
        parent::tearDown();
    }

    public function testThePaymentPageHasTheCheckoutsFrame(): void
    {
        $this->toSummary();
        $response = $this->send('checkout/summary', []);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('checkout/payment', rtrim((string) $response->getHeader('Location'), '/'));

        $body = $this->page('checkout/payment');
        $this->assertStringContainsString('silvershop-checkout--payment', $body);
        $this->assertMatchesRegularExpression('#<h1 class="silvershop-checkout__title"[^>]*>Payment</h1>#', $body);
        $this->assertStringNotContainsString('Make Payment', $body);
        $this->assertStringContainsString('Fill in your card details.', $body);

        // every step done and linked, none current, no "Step x of y"
        $this->assertSame(3, substr_count($body, 'silvershop-checkout-progress__item--done'));
        $this->assertStringNotContainsString('aria-current="step"', $body);
        $this->assertStringNotContainsString('Step 3 of 3', $body);
        $this->assertMatchesRegularExpression('#href="[^"]*checkout/summary"[^>]*>.*Back to your order#s', $body);

        // the part's form, the summary beside it
        $this->assertStringContainsString('silvershop-checkout-form__fields', $body);
        $this->assertStringContainsString('silvershop-checkout__aside', $body);
        $this->assertMatchesRegularExpression(
            '#<button class="silvershop-ui-button[^>]*>Pay \D*10\.00</button>#',
            $body
        );

        // the card fields
        $this->assertMatchesRegularExpression('#<label[^>]*>\s*Card number#', $body);
        $this->assertMatchesRegularExpression('#<input[^>]*name="number"[^>]*>#', $body);
        $this->assertStringContainsString('autocomplete="cc-number"', $body);
        $this->assertStringContainsString('inputmode="numeric"', $body);
        $this->assertStringContainsString('autocomplete="cc-csc"', $body);
        $this->assertStringContainsString('autocomplete="cc-exp-month"', $body);
        $this->assertMatchesRegularExpression(
            '#<fieldset class="[^"]*silvershop-checkout-card-expiry[^"]*"[^>]*>\s*<legend[^>]*>Expiry date</legend>#',
            $body
        );
        $this->assertStringContainsString('01 - January', $body);
        $this->assertStringContainsString('Test payment: the card details are filled in for you', $body);
        $this->assertStringNotContainsString('Dummy data has been added', $body);
    }

    public function testThePaymentPageWaitsForTheSteps(): void
    {
        $response = $this->get('checkout/payment');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('contactdetails', (string) $response->getHeader('Location'));
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        $this->toSummary();
        Config::modify()->set(CheckoutPart::class, 'enabled', false);

        $body = $this->page('checkout/payment');
        $this->assertStringContainsString('Make Payment', $body);
        $this->assertStringNotContainsString('autocomplete="cc-number"', $body);
        $this->assertStringNotContainsString('parts/checkout/client', $body);
    }

    // Paying goes through omnipay, whose money library needs bcmath.
    #[RequiresPhpExtension('bcmath')]
    public function testTheCardPaymentStillPlacesTheOrder(): void
    {
        $this->toSummary();
        $this->send('checkout/summary', []);

        $response = $this->send('checkout/payment', [
            'name' => 'Ada Lovelace',
            'number' => '4242424242424242',
            'expiryMonth' => '12',
            'expiryYear' => (string) ((int) date('Y') + 2),
            'cvv' => '123',
        ]);

        $this->assertSame(302, $response->getStatusCode());
        $order = Order::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotNull($order);
        $this->assertNotSame('Cart', $order->Status, 'the order is placed');
        $this->assertSame('Captured', (string) $order->Payments()->first()?->Status);
    }

    public function testTheCardFieldsSpeakTheVisitorsLanguage(): void
    {
        $locale = i18n::get_locale();
        i18n::set_locale('nl_NL');
        try {
            $fields = GatewayFieldsFactory::create('Dummy', ['Card'])->getCardFields();
            $form = Form::create(null, 'PaymentForm', $fields, FieldList::create(FormAction::create('submitpayment')));
            CardFields::singleton()->apply($form, null);

            $this->assertSame('Kaartnummer', $form->Fields()->dataFieldByName('number')->Title());
            $this->assertSame('Beveiligingscode', $form->Fields()->dataFieldByName('cvv')->Title());
            $month = $form->Fields()->dataFieldByName('expiryMonth');
            $this->assertInstanceOf(DropdownField::class, $month);
            $this->assertSame('01 - januari', $month->getSource()[1]);
            $groups = array_filter($form->Fields()->toArray(), fn ($field) => $field instanceof FieldGroup);
            $this->assertSame('Vervaldatum', reset($groups)->Title());
        } finally {
            i18n::set_locale($locale);
        }
    }

    private function page(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    /**
     * Fill the form on $url: each given field by its name or the end of its (namespaced) name, then press its button.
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
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $body, $hidden, PREG_SET_ORDER);
        foreach ($hidden as [, $name, $value]) {
            $data[$name] ??= html_entity_decode($value);
        }

        return $this->post(html_entity_decode($form[1]), $data);
    }

    private function toSummary(): void
    {
        $this->send('checkout', ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com']);
        $this->send('checkout/shippingaddress', [
            'Country' => 'NL',
            'Address' => 'Damrak 1',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
        ]);
    }
}
