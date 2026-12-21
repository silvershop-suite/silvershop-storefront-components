<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\CheckoutConfig;
use SilverShop\Model\Order;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\Member;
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

    public function testTheBrowserCanFillInTheCustomersDetails(): void
    {
        $this->logOut();
        $body = $this->page();

        $expected = ['CustomerDetails_Email' => 'email'];
        foreach (['CustomerDetails', 'ShippingAddress', 'BillingAddress'] as $component) {
            $expected[$component . '_FirstName'] = 'given-name';
            $expected[$component . '_Surname'] = 'family-name';
        }
        foreach (['ShippingAddress', 'BillingAddress'] as $component) {
            $expected[$component . '_Address'] = 'address-line1';
            $expected[$component . '_City'] = 'address-level2';
            $expected[$component . '_State'] = 'address-level1';
            $expected[$component . '_PostalCode'] = 'postal-code';
            $expected[$component . '_Country'] = 'country';
            $expected[$component . '_Phone'] = 'tel';
        }
        foreach ($expected as $name => $token) {
            $this->assertMatchesRegularExpression(
                '/<(?:input|select)[^>]*name="[^"]*' . $name . '"[^>]*autocomplete="' . $token . '"/',
                $body
            );
        }
        // a password manager may suggest one for the new account; core itself always says "off"
        foreach (['_Password', '_ConfirmPassword'] as $name) {
            $this->assertMatchesRegularExpression(
                '/<input[^>]*name="[^"]*Membership_Password\[' . $name . '\]"[^>]*autocomplete="new-password"/',
                $body
            );
        }
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*type="password"[^>]*autocomplete="off"/', $body);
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

    public function testTheAccountIsAChoiceWithTheContactEmail(): void
    {
        $this->logOut();
        $body = $this->page();

        $this->assertMatchesRegularExpression(
            '#silvershop-checkout-section--account[^>]*>\s*<legend>Account \(optional\)</legend>#',
            $body
        );
        $this->assertMatchesRegularExpression('/<input[^>]*name="SilverShopCreateAccount"/', $body);
        $this->assertDoesNotMatchRegularExpression('/name="SilverShopCreateAccount"[^>]*checked/', $body);
        $this->assertStringNotContainsString('Membership_Email', $body, 'no second email address');
        // without script the password stays visible, and isn't required
        $this->assertMatchesRegularExpression('/<input[^>]*type="password"[^>]*Membership_Password/', $body);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*Membership_Password[^>]*required/', $body);
    }

    #[RequiresPhpExtension('bcmath')]
    public function testWithoutTheBoxAPasswordIsIgnoredAndTheOrderIsAGuestOrder(): void
    {
        $this->logOut();
        $response = $this->send($this->guest(), $this->password('Correct-Horse-Battery-9'));

        $this->assertSame(302, $response->getStatusCode());
        $order = Order::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotSame('Cart', $order->Status, 'the order is placed');
        $this->assertSame(0, (int) $order->MemberID);
        $this->assertNull(Member::get()->filter('Email', 'ada@example.com')->first(), 'no account');
    }

    #[RequiresPhpExtension('bcmath')]
    public function testWithTheBoxAndAPasswordTheAccountIsCreatedWithTheContactEmail(): void
    {
        // a signed-in customer's order links to the account page
        $account = AccountPage::create(['Title' => 'Account', 'URLSegment' => 'account']);
        $account->write();
        $account->publishSingle();
        $this->logOut();
        $response = $this->send(
            $this->guest() + ['SilverShopCreateAccount' => '1'],
            $this->password('Correct-Horse-Battery-9')
        );

        $this->assertSame(302, $response->getStatusCode());
        $member = Member::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotNull($member, 'account created');
        $this->assertSame('Ada', $member->FirstName);
        $order = Order::get()->filter('Email', 'ada@example.com')->first();
        $this->assertNotSame('Cart', $order->Status);
        $this->assertSame((int) $member->ID, (int) $order->MemberID);
    }

    public function testWithTheBoxAndNoPasswordThePasswordIsAskedFor(): void
    {
        $this->logOut();
        $this->send($this->guest() + ['SilverShopCreateAccount' => '1'], $this->password(''));

        $body = $this->page();
        $this->assertStringContainsString('Please check the following:', $body);
        $this->assertMatchesRegularExpression(
            '/data-silvershop-checkout-error="[^"]*Membership_Password"[^>]*>Choose a password to create the/',
            $body
        );
        $this->assertMatchesRegularExpression('/name="SilverShopCreateAccount"[^>]*checked/', $body, 'as sent');
        $this->assertSame('Cart', Order::get()->first()->Status);
        $this->assertNull(Member::get()->filter('Email', 'ada@example.com')->first());
    }

    public function testAShopThatRequiresAnAccountKeepsCoresFields(): void
    {
        $this->logOut();
        Config::modify()->set(CheckoutConfig::class, 'membership_required', true);
        $body = $this->page();

        $this->assertStringNotContainsString('SilverShopCreateAccount', $body);
        $this->assertStringContainsString('<legend>Create an account</legend>', $body);
    }

    /**
     * @return array<string, string>
     */
    private function guest(): array
    {
        return self::CONTACT + $this->address('ShippingAddress') + ['BillingSameAsShipping' => '1'];
    }

    /**
     * Core's password and confirmation, as the browser sends them.
     *
     * @return array<string, array<string, string>>
     */
    private function password(string $password): array
    {
        return ['SilverShop-Checkout-Component-Membership_Password' => [
            '_Password' => $password,
            '_ConfirmPassword' => $password,
        ]];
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
     * @param array<string, mixed> $extra sent as they are
     */
    private function send(array $values, array $extra = []): HTTPResponse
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

        return $this->post(html_entity_decode($form[1]), $extra + $data);
    }
}
