<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Confirmation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\OrderProcessor;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\CheckoutPageController;
use SilverShop\Page\Product;
use SilverShop\Shipping\Model\ShippingMethod;
use SilverShop\StorefrontComponents\Confirmation\ConfirmationPart;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\OrderModulesStub;
use SilverShop\StorefrontComponents\Tests\Confirmation\Stub\OrderFulfilmentStub;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Control\Director;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Omnipay\Model\Message\PaymentMessage;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The page after ordering, on the pages of silvershop-suite/order-confirmation: every state, and only what is true for
 * the order.
 */
class ConfirmationPageTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $required_extensions = [
        Order::class => [OrderModulesStub::class, OrderFulfilmentStub::class],
    ];

    private const PLACED = '2026-12-10 12:06:00';

    protected function setUp(): void
    {
        parent::setUp();
        // The day the orders are placed: from the next day the page is the order's own (see AccountGuestTest).
        DBDatetime::set_mock_now(self::PLACED);
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual']);
        SSViewer::set_themes([
            '$public',
            ConfirmationPart::THEME,
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);
        foreach ([CartPage::class => 'cart', CheckoutPage::class => 'checkout'] as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            if ($page instanceof CheckoutPage) {
                $page->PurchaseComplete = '<p>We love your taste.</p>';
            }
            $page->write();
            $page->publishSingle();
        }
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes([
            '$public',
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);
        $body = $this->page($this->order('Authorized')->ConfirmationLink());

        $this->assertStringContainsString('class="order-confirmation ', $body, "the module's own template");
        $this->assertStringNotContainsString('silvershop-confirmation', $body);
        $this->assertStringNotContainsString('parts/confirmation/client', $body);
    }

    public function testAnOrderOnInvoiceIsConfirmedWithWhatIsStillToPay(): void
    {
        $body = $this->page($this->order('Authorized')->ConfirmationLink());

        $this->assertStringContainsString('parts/confirmation/client/confirmation.css', $body);
        $this->assertStringContainsString('parts/checkout/client/checkout.css', $body);
        $this->assertStringNotContainsString('confirmation.js', $body, 'nothing to wait for');
        $this->assertSame(1, substr_count($body, '<h1'));
        $this->assertMatchesRegularExpression('#<h1[^>]*>Thank you for your order</h1>#', $body);
        $this->assertStringContainsString('<title>Thank you for your order</title>', $body);
        $this->assertMatchesRegularExpression('#<dt>Order number</dt><dd>\d+</dd>#', $body);
        $this->assertStringContainsString('December 10, 2026', $body);
        $this->assertStringContainsString('We love your taste.', $body);
        $this->assertStringNotContainsString('<table', $body);

        $this->assertMatchesRegularExpression(
            '#line__title">Mug</p>.*\$10\.00 each.*line__total">\$20\.00</p>#s',
            $body
        );
        $this->assertMatchesRegularExpression('#<dt>Payment</dt><dd>[^<]+<br>Still to pay: \$20\.00</dd>#', $body);
        $this->assertStringContainsString('<dt>Delivery address</dt><dd>Damrak 1<br>', $body);
        $this->assertStringContainsString('<dt>Billing address</dt><dd>Same as the delivery address</dd>', $body);
        $this->assertStringNotContainsString('>Unpaid<', $body, 'no bare status label');
    }

    public function testThePageIsNeverCached(): void
    {
        $response = $this->get($this->order('Authorized')->ConfirmationLink());

        $this->assertStringContainsString('no-store', (string) $response->getHeader('Cache-Control'));
    }

    public function testThePageTakesTheSitesOwnWidth(): void
    {
        Config::modify()->set(ComponentsTemplateGlobals::class, 'container_class', 'container-xl');

        $this->assertStringContainsString(
            'silvershop-confirmation--success container-xl"',
            $this->page($this->order('Authorized')->ConfirmationLink())
        );
    }

    public function testAnEmailIsOnlyMentionedWhenTheShopSendsOne(): void
    {
        $sent = 'The confirmation has been sent to ada@example.com.';
        $order = $this->order('Authorized');
        $body = $this->page($order->ConfirmationLink());
        $this->assertStringNotContainsString($sent, $body, 'core sends no confirmation by default');
        $this->assertStringContainsString('Keep the order number', $body);

        Config::modify()->set(OrderProcessor::class, 'send_confirmation', true);
        $this->assertStringContainsString($sent, $this->page($order->ConfirmationLink()));

        Config::modify()->set(OrderProcessor::class, 'send_confirmation', false);
        $order->ReceiptSent = self::PLACED;
        $order->write();
        $this->assertStringContainsString($sent, $this->page($order->ConfirmationLink()), 'the receipt');
    }

    public function testAnEmailFollowsAPendingPaymentWhenCoreSendsTheReceipt(): void
    {
        $later = 'As soon as the payment is confirmed, we will send an email to ada@example.com.';
        $order = $this->order('PendingPurchase');
        // Also when core already sent a confirmation, as it does when the order is placed.
        foreach ([false, true] as $isConfirmed) {
            Config::modify()->set(OrderProcessor::class, 'send_confirmation', $isConfirmed);
            Config::modify()->set(Order::class, 'send_receipt', true);
            $this->assertStringContainsString($later, $this->page($order->ConfirmationLink()));
            Config::modify()->set(Order::class, 'send_receipt', false);
            $this->assertStringNotContainsString($later, $this->page($order->ConfirmationLink()));
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<int, string> $expected
     */
    #[DataProvider('provideSteps')]
    public function testWhatHappensNextIsTrueForTheOrder(array $fields, bool $method, array $expected): void
    {
        $order = $this->order('Authorized', $fields);
        if ($method) {
            $this->shipWith($order);
        }
        $body = $this->page($order->ConfirmationLink());

        preg_match_all('#steps__item"><span>(.*?)</span>#', $body, $steps);
        $this->assertSame($expected, str_replace("\u{2060}", '', $steps[1]));
        $this->assertSame($expected !== [], str_contains($body, 'What happens next'));
        $this->assertStringNotContainsString('1 to 2 working days).', $body, "the module's fixed promise");
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: bool, 2: array<int, string>}>
     */
    public static function provideSteps(): array
    {
        $prepare = 'We prepare your order.';
        $moment = 'Friday 11 December 2026 · 09:00–12:00';
        $nice = 'Friday 11 December 2026, 09:00–12:00';

        return [
            'nothing known' => [[], false, [$prepare]],
            'a method without a time' => [[], true, [$prepare, 'We send it to the delivery address.']],
            'a chosen time' => [['StubMoment' => $moment], true, [$prepare, "We deliver it on $nice."]],
            'as soon as possible' => [
                ['StubMoment' => 'asap'],
                true,
                [$prepare, 'We deliver it as soon as possible.'],
            ],
            'pick-up at a chosen time' => [
                ['StubMoment' => $moment, 'StubPickup' => true],
                true,
                [$prepare, "You can pick it up on $nice."],
            ],
            'pick-up as soon as possible' => [
                ['StubMoment' => 'asap', 'StubPickup' => true],
                true,
                [$prepare, 'We send an email when it is ready to be picked up.'],
            ],
            'ready to be picked up' => [
                ['StubPickup' => true, 'StubReady' => true],
                true,
                ['Your order is ready to be picked up.'],
            ],
            'sent' => [['Status' => 'Sent'], true, ['Your order is on its way.']],
            'complete' => [['Status' => 'Complete'], true, []],
        ];
    }

    public function testDeliveryShowsTheMethodWithTheTimeOrTheShopsOwnDescription(): void
    {
        $order = $this->order('Authorized');
        $this->shipWith($order);
        $this->assertStringContainsString(
            '<dt>Delivery</dt><dd>Post<br>1 to 2 working days</dd>',
            $this->page($order->ConfirmationLink())
        );

        $order->setField('StubMoment', 'Friday 11 December 2026');
        $order->write();
        $this->assertStringContainsString(
            '<dt>Delivery</dt><dd>Post<br>Friday 11 December 2026</dd>',
            $this->page($order->ConfirmationLink())
        );
    }

    public function testAPickUpShowsTheStoreAndNoDeliveryAddress(): void
    {
        $order = $this->order('Authorized', ['StubPickup' => true]);
        $this->shipWith($order);
        $body = $this->page($order->ConfirmationLink());

        $this->assertStringContainsString('<br><strong>The shop</strong><br>Kerkstraat 1</dd>', $body);
        $this->assertStringNotContainsString('<dt>Delivery address</dt>', $body);
        $this->assertStringContainsString('<dt>Billing address</dt><dd>Damrak 1<br>', $body);
    }

    public function testABusinessOrderAsAGiftWithAnotherBillingAddress(): void
    {
        $billing = Address::create([
            'Company' => 'Example BV',
            'Address' => 'Dam 2',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 NP',
            'Country' => 'NL',
        ]);
        $billing->write();
        $order = $this->order('Authorized', [
            'BillingAddressID' => $billing->ID,
            'VATNumber' => 'NL123456789B01',
            'IsGift' => true,
            'GiftMessage' => "Enjoy <3\nAda",
            'Notes' => 'Ring twice',
        ]);
        $body = $this->page($order->ConfirmationLink());

        $this->assertStringContainsString('VAT number: NL123456789B01</dd>', $body);
        $this->assertStringContainsString('<dt>Billing address</dt><dd>Example BV<br>Dam 2<br>', $body);
        $this->assertStringContainsString('<dt>Gift</dt><dd>“Enjoy &lt;3<br>Ada”</dd>', $body);
        $this->assertStringContainsString('<dt>Order notes</dt><dd>Ring twice</dd>', $body);
    }

    public function testACopyOfTheDeliveryAddressIsTheSameAddress(): void
    {
        $order = $this->order('Authorized');
        $copy = $order->ShippingAddress()->duplicate();
        $order->BillingAddressID = $copy->ID;
        $order->write();

        $this->assertStringContainsString('Same as the delivery address', $this->page($order->ConfirmationLink()));
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('providePayments')]
    public function testThePaymentInWords(string $gateway, string $status, array $fields, string $expected): void
    {
        $order = $this->order($status, $fields, $gateway);

        $this->assertMatchesRegularExpression(
            '#<dt>Payment</dt><dd>[^<]+<br>' . preg_quote($expected, '#') . '</dd>#',
            $this->page($order->ConfirmationLink())
        );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}>
     */
    public static function providePayments(): array
    {
        $paid = ['Status' => 'Paid', 'Paid' => self::PLACED, 'ReceiptSent' => self::PLACED];

        return [
            'paid' => ['Dummy', 'Captured', $paid, 'Paid'],
            'invoice paid later' => ['Manual', 'Authorized', $paid, 'Paid'],
            'reserved on a card' => ['Dummy', 'Authorized', [], '$20.00 reserved'],
            'refunded' => ['Dummy', 'Refunded', $paid, 'Refunded'],
            'being confirmed' => ['Dummy', 'PendingPurchase', [], 'Awaiting confirmation'],
        ];
    }

    public function testWhileThePaymentIsBeingConfirmedThePageChecksByItself(): void
    {
        $order = $this->order('PendingPurchase', [], 'Dummy');
        $body = $this->page($order->ConfirmationLink());
        [$head, $content] = explode('</head>', $body, 2);

        $this->assertStringContainsString('Your payment is being processed', $content);
        $this->assertStringContainsString('we will send an email to ada@example.com', $content);
        $this->assertStringContainsString('role="status" data-oc-poll="' . $order->StatusLink() . '"', $content);
        $this->assertStringContainsString('data-oc-failed="' . $order->FailedLink(), $content);
        $this->assertStringContainsString('data-oc-timeout-text="', $content);
        $this->assertStringContainsString('parts/confirmation/client/confirmation.js', $body);
        $this->assertStringContainsString('<noscript><meta http-equiv="refresh" content="15"></noscript>', $head);
        $this->assertStringContainsString('As soon as the payment is confirmed, we prepare your order.', $content);
        $this->assertStringNotContainsString('We love your taste.', $content);

        Config::modify()->set(ConfirmationPart::class, 'js', false);
        $body = $this->page($order->ConfirmationLink());
        $this->assertStringNotContainsString('confirmation.js', $body);
        $this->assertStringNotContainsString('<noscript>', $body);
        $this->assertStringContainsString('<meta http-equiv="refresh" content="15">', $body);
    }

    public function testAFailedPaymentCanBeTriedAgainOnBothPages(): void
    {
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual', 'Dummy']);
        $order = $this->order('Void', [], 'Dummy');

        foreach ([$order->FailedLink(), $order->ConfirmationLink()] as $link) {
            $body = $this->page($link);
            $this->assertStringContainsString('The payment did not go through', $body);
            $this->assertStringContainsString('Nothing has been charged.', $body);
            $this->assertStringContainsString('class="silvershop-checkout-option"', $body);
            $this->assertStringNotContainsString('value="Manual"', $body);
            $this->assertMatchesRegularExpression(
                '#<button[^>]*name="action_dopayment"[^>]*>Pay \$20\.00</button>#',
                $body
            );
            $this->assertStringNotContainsString('What happens next', $body);
            $this->assertStringNotContainsString('Thank you', $body);
        }

        $this->assertStringContainsString(
            'The payment was cancelled',
            $this->page($order->FailedLink() . '&status=cancelled')
        );
    }

    // Paying goes through omnipay, whose money library needs bcmath.
    #[RequiresPhpExtension('bcmath')]
    public function testPayingAgainEndsOnTheThankYouPage(): void
    {
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Dummy']);
        Config::modify()->set(Email::class, 'admin_email', 'shop@example.com');
        $order = $this->order('Void', [], 'Dummy');
        $this->becomeAnotherVisitor();
        preg_match('/<form[^>]*action="([^"]+)"/', $this->page($order->FailedLink()), $form);

        $response = $this->post($form[1], [
            'OrderID' => $order->ID,
            'PaymentMethod' => 'Dummy',
            'name' => 'Ada Lovelace',
            'number' => '4242424242424242',
            'expiryMonth' => '12',
            'expiryYear' => (string) ((int) date('Y') + 2),
            'cvv' => '123',
            'action_dopayment' => '1',
        ], ['Referer' => Director::absoluteURL($order->FailedLink())]);
        $this->assertSame(302, $response->getStatusCode());

        $body = $this->page(Director::makeRelative((string) $response->getHeader('Location')));
        $this->assertStringContainsString('Thank you for your order', $body);
        $this->assertStringContainsString('<br>Paid</dd>', $body);
        $this->assertEmailSent('ada@example.com');
        $this->assertStringContainsString('The confirmation has been sent to ada@example.com.', $body);
    }

    public function testTheProvidersOwnMessageIsOnlyShownWhenTheShopWantsThat(): void
    {
        $order = $this->order('Void', [], 'Dummy');
        PaymentMessage::create([
            'Type' => 'PurchaseError',
            'Message' => 'Card <declined>',
            'PaymentID' => $order->Payments()->first()->ID,
        ])->write();
        $this->assertStringNotContainsString('declined', $this->page($order->FailedLink()));

        Config::modify()->set(CheckoutPageController::class, 'show_gateway_error_messages', true);
        $this->assertStringContainsString('role="alert">Card &lt;declined&gt;</p>', $this->page($order->FailedLink()));
    }

    public function testWithoutAnOnlinePaymentMethodThePageSaysToContactTheShop(): void
    {
        $body = $this->page($this->order('Void', [], 'Dummy')->FailedLink());

        $this->assertStringContainsString('Contact us to pay for your order', $body);
        $this->assertStringNotContainsString('action_dopayment', $body);
    }

    public function testAnUnclearPaymentCannotBeCancelled(): void
    {
        $link = $this->order('Void', [], 'Dummy')->FailedLink() . '&status=error';
        $body = $this->page($link);
        $this->assertStringContainsString('please do not pay again', $body);
        $this->assertStringNotContainsString('action_docancel', $body);
        $this->assertStringNotContainsString('silvershop-confirmation-retry', $body);

        Config::modify()->set(Payment::class, 'allowed_gateways', ['Dummy']);
        $body = $this->page($link);
        $this->assertStringContainsString('action_dopayment', $body);
        $this->assertStringNotContainsString('action_docancel', $body);
    }

    public function testAPaidOrderNeverLooksUnpaid(): void
    {
        $order = $this->order('Captured', ['Status' => 'Paid', 'Paid' => self::PLACED, 'ReceiptSent' => self::PLACED]);

        $body = $this->page($order->FailedLink());
        $this->assertStringContainsString('This order is already paid', $body);
        $this->assertStringContainsString('href="' . $order->ConfirmationLink() . '"', $body);
        $this->assertStringNotContainsString('<form', $body);

        $body = $this->page($order->ConfirmationLink() . '&status=cancelled');
        $this->assertStringContainsString('Thank you for your order', $body);
        $this->assertStringNotContainsString('Nothing has been charged', $body);
    }

    public function testAVisitorWithOnlyTheLinkCanUseTheForm(): void
    {
        $order = $this->order('Void', [], 'Dummy');
        $this->becomeAnotherVisitor();
        $body = $this->page($order->FailedLink());
        $this->assertSame(1, preg_match('/<form[^>]*action="([^"]+)"/', $body, $form));

        $response = $this->post($form[1], ['OrderID' => $order->ID, 'action_docancel' => '1'], [
            'Referer' => Director::absoluteURL($order->FailedLink()),
        ]);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('MemberCancelled', Order::get()->byID($order->ID)->Status);

        $body = $this->page($order->FailedLink());
        $this->assertMatchesRegularExpression('#<h1[^>]*>This order was cancelled</h1>#', $body);
        $this->assertStringNotContainsString('<form', $body);
    }

    public function testSomeoneElsesOrderStaysHidden(): void
    {
        $order = $this->order('Authorized');
        $this->becomeAnotherVisitor();

        $this->assertSame(404, $this->get('checkout/complete/' . $order->ID)->getStatusCode());
        $this->assertSame(404, $this->get('checkout/failed/' . $order->ID)->getStatusCode());
    }

    /**
     * A placed order of two mugs with a payment in this status.
     *
     * @param array<string, mixed> $fields
     */
    private function order(string $paymentStatus, array $fields = [], string $gateway = 'Manual'): Order
    {
        $product = Product::create(['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        $product->write();
        $product->publishSingle();
        $this->get('cart/add/SilverShop-Page-Product/' . $product->ID . '?quantity=2');

        $address = Address::create([
            'Address' => 'Damrak 1',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
            'Country' => 'NL',
        ]);
        $address->write();
        $order = Order::get()->filter('Status', 'Cart')->first();
        $order->calculate();
        $order->update($fields + [
            'Status' => 'Unpaid',
            'Placed' => self::PLACED,
            'FirstName' => 'Ada',
            'Surname' => 'Lovelace',
            'Email' => 'ada@example.com',
            'ShippingAddressID' => $address->ID,
            'BillingAddressID' => $address->ID,
        ]);
        $order->write();
        Payment::create([
            'Gateway' => $gateway,
            'Status' => $paymentStatus,
            'MoneyAmount' => 20,
            'MoneyCurrency' => 'USD',
            'OrderID' => $order->ID,
        ])->write();

        return Order::get()->byID($order->ID);
    }

    private function becomeAnotherVisitor(): void
    {
        ShoppingCart::singleton()->clear(false);
        $this->session()->clearAll();
    }

    private function shipWith(Order $order): void
    {
        $method = ShippingMethod::create(['Name' => 'Post', 'Description' => '1 to 2 working days']);
        $method->write();
        $order->setField('ShippingMethodID', $method->ID);
        $order->write();
    }

    private function page(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }
}
