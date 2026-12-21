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
use SilverShop\StorefrontComponents\Checkout\CheckoutPageControllerExtension;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\FormattedAddressStub;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\OrderModulesStub;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\SecurityToken;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\View\SSViewer;

/**
 * The checkout part on core's stepped checkout: progress, heading, back link, errors, review, the final button and a
 * notice after an unfinished payment.
 */
class CheckoutPartTest extends FunctionalTest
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
        // setupSteps() adds the steps to the controller at runtime; removed, their methods don't stay cached for the
        // controller in later tests (a one-page checkout would still find the stepped index()).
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
        $this->assertMatchesRegularExpression('/data-silvershop-checkout-error="[^"]*_FirstName"/', $body);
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

    public function testTheAddressStartsWithTheNameFromTheContactStep(): void
    {
        $this->send('checkout', ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com']);

        $body = $this->page('checkout/shippingaddress');
        $this->assertMatchesRegularExpression('/<input[^>]*name="[^"]*_FirstName"[^>]*value="Ada"/', $body);
        $this->assertMatchesRegularExpression('/<input[^>]*name="[^"]*_Surname"[^>]*value="Lovelace"/', $body);
        $this->assertMatchesRegularExpression('/name="[^"]*_FirstName"[^>]*autocomplete="given-name"/', $body);
        $this->assertMatchesRegularExpression('/name="[^"]*_Address"[^>]*autocomplete="address-line1"/', $body);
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

    public function testTheReviewShowsTheCompanyVatNumberAndGift(): void
    {
        $this->send('checkout', ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com']);
        $this->send('checkout/shippingaddress', [
            'Company' => 'Example BV',
            'Phone' => '020 123 4567',
            'Country' => 'NL',
            'Address' => 'Damrak 1',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
        ]);
        $order = ShoppingCart::curr();
        $order->update(['VATNumber' => 'NL123456789B01', 'IsGift' => 1, 'GiftMessage' => 'Enjoy'])->write();

        $summary = $this->page('checkout/summary');
        $this->assertMatchesRegularExpression(
            '#<dd>Ada Lovelace<br>Example BV<br>ada@example.com<br>020 123 4567<br>VAT number: NL123456789B01</dd>#',
            (string) preg_replace('/\s*(<[^>]+>)\s*/', '$1', $summary)
        );
        $this->assertMatchesRegularExpression('/<dd>Example BV<br>Damrak 1/', $summary);
        $this->assertMatchesRegularExpression('#<dt>Gift</dt>\s*<dd>“Enjoy”</dd>#', $summary);
    }

    public function testTheTermsAreOneSentenceWhateverThePagesTitle(): void
    {
        $terms = SiteTree::create(['Title' => 'Small print 2026', 'URLSegment' => 'small-print']);
        $terms->write();
        $terms->publishSingle();
        $config = SiteConfig::current_site_config();
        $config->TermsPageID = $terms->ID;
        $config->write();
        $this->toSummary();

        $this->assertMatchesRegularExpression(
            '#I agree to the <a href="[^"]*small-print/?" target="_blank">terms and conditions</a>#',
            $this->page('checkout/summary')
        );
    }

    public function testThePageTakesTheSitesOwnWidth(): void
    {
        $this->assertStringContainsString('silvershop-checkout container"', $this->page('checkout'));

        Config::modify()->set(ComponentsTemplateGlobals::class, 'container_class', 'container-xl');
        $this->assertStringContainsString('silvershop-checkout container-xl"', $this->page('checkout'));
    }

    public function testALaterStepSendsBackToTheFirstUnfinishedOne(): void
    {
        $response = $this->get('checkout/shippingaddress');
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('checkout/contactdetails', (string) $response->getHeader('Location'));

        $this->send('checkout', ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.com']);
        $this->assertSame(200, $this->get('checkout/shippingaddress')->getStatusCode(), 'the next step opens');
        $this->assertSame(302, $this->get('checkout/paymentmethod')->getStatusCode(), 'but not past the address');
    }

    public function testAnOrderThatChangedSinceItWasShownIsNotPlaced(): void
    {
        $this->toSummary();
        [$action, $data] = $this->formData('checkout/summary', ['ReadTermsAndConditions' => '1']);
        $this->assertArrayHasKey(CheckoutPageControllerExtension::SEEN_FIELD, $data);

        // The order changes while the customer looks at the summary (here: another tab adds a mug).
        $item = ShoppingCart::curr()->Items()->first();
        $item->Quantity = 2;
        $item->write();

        $response = $this->post($action, $data);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('checkout/summary', (string) $response->getHeader('Location'));
        $this->assertSame('Cart', ShoppingCart::curr()->Status, 'not placed');
        $this->assertSame(0, Payment::get()->count(), 'nothing charged');
        $this->assertStringContainsString('Your order changed before it was placed', $this->page('checkout/summary'));
    }

    // Placing the order goes through omnipay, whose money library needs bcmath.
    #[RequiresPhpExtension('bcmath')]
    public function testSendingTheLastStepAgainShowsThePlacedOrder(): void
    {
        $this->toSummary();
        [$action, $data] = $this->formData('checkout/summary', ['ReadTermsAndConditions' => '1']);

        $first = $this->post($action, $data);
        $this->assertSame(302, $first->getStatusCode());
        $again = $this->post($action, $data);
        $this->assertSame(302, $again->getStatusCode(), 'no error');
        $this->assertSame((string) $first->getHeader('Location'), (string) $again->getHeader('Location'));
        // where silvershop-suite/order-confirmation shows a placed order
        $this->assertStringContainsString('checkout/complete/', (string) $again->getHeader('Location'));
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
        [$action, $data] = $this->formData($url, $values);

        return $this->post($action, $data);
    }

    /**
     * The form on $url filled with $values: its action and the data to post.
     *
     * @param array<string, string> $values
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function formData(string $url, array $values): array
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

        return [html_entity_decode($form[1]), $data];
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
