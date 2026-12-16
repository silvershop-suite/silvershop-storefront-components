<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Account;

use SilverShop\Model\Order;
use SilverShop\Page\AccountPage;
use SilverShop\StorefrontComponents\Account\AccountPart;
use SilverStripe\Core\Config\Config;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\View\SSViewer;

/**
 * The customer's orders and one order: only the customer's own, where each stands in words, paying and cancelling
 * with core's form, and the blocks of modules.
 */
class AccountPageTest extends AccountTestCase
{
    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes([
            '$public',
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);
        $this->order($this->customer);
        $this->logInAs($this->customer);
        $body = $this->page('account');

        $this->assertStringNotContainsString('silvershop-account-menu', $body);
        $this->assertStringNotContainsString('parts/account/client', $body);
        $this->assertStringContainsString('silvershop-order-history', $body, "core's own list");
    }

    public function testTheHeadersAccountLink(): void
    {
        $html = $this->accountLink();
        $this->assertStringContainsString('href="' . AccountPage::get()->first()->Link() . '"', $html);
        $this->assertStringContainsString('<span class="silvershop-ui-hidden-text">Account</span>', $html);

        AccountPage::get()->first()->doArchive();
        $html = $this->accountLink();
        $this->assertStringNotContainsString('<a', $html, 'a shop without an account page');
    }

    private function accountLink(): string
    {
        return (string) SSViewer::create('SilverShop/Storefront/Account/AccountLink')->process(ArrayData::create());
    }

    /**
     * With the data silvershop-suite/stock-alerts gives.
     */
    public function testEachAlertSaysWhatItIsForAndWhereItStands(): void
    {
        $alert = ['BuyableLink' => '/mug', 'BuyableSummary' => 'Mug', 'UnsubscribeLink' => '/stock-alert/stop/abc'];
        $created = DBField::create_field('Datetime', '2026-12-10 10:00:00');
        $html = (string) SSViewer::create('SilverShop/Storefront/Account/AccountAlerts')->process(ArrayData::create([
            'MemberStockAlerts' => ArrayList::create([
                ArrayData::create($alert + [
                    'TypeNice' => 'Back-in-stock alert',
                    'Status' => 'Verified',
                    'StatusNice' => 'Waiting',
                    'Created' => $created,
                ]),
                ArrayData::create($alert + [
                    'TypeNice' => 'Price-drop alert',
                    'isPriceDrop' => true,
                    'SubscribedPrice' => DBField::create_field('Currency', 12.5),
                    'Status' => 'Notified',
                    'StatusNice' => 'Notified',
                    'Created' => $created,
                    'NotifiedAt' => DBField::create_field('Datetime', '2026-12-12 10:00:00'),
                ]),
            ]),
        ]));

        $this->assertSame(2, substr_count($html, 'class="silvershop-account-alert"'));
        $this->assertSame(2, substr_count($html, '<a href="/mug">Mug</a>'));
        $this->assertSame(2, substr_count($html, 'silvershop-ui-icon--box'), 'a product without a photo');
        $this->assertMatchesRegularExpression('#icon--bell.*?</svg>\s*Back-in-stock alert</span>#s', $html);
        $this->assertStringContainsString('silvershop-account-status--wait">Waiting</span>', $html);
        $this->assertStringContainsString('Dec 10, 2026', $html);
        $this->assertMatchesRegularExpression('#icon--tag.*?</svg>\s*Price-drop alert, below \$12.50</span>#s', $html);
        $this->assertStringContainsString('silvershop-account-status--good">Notified</span>', $html);
        $this->assertStringContainsString('Dec 12, 2026', $html, 'when the message went out');
        $this->assertStringContainsString('<span class="silvershop-ui-hidden-text">Remove: Mug</span>', $html);
    }

    public function testAGuestIsSentToLogIn(): void
    {
        $response = $this->get('account');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('Security/login', (string) $response->getHeader('Location'));
    }

    public function testTheListShowsTheCustomersOwnOrdersInWords(): void
    {
        $older = $this->order($this->customer, ['Placed' => '2026-12-01 09:00:00'], 'Authorized', 'Manual', true);
        $newer = $this->order($this->customer, ['Status' => 'MemberCancelled']);
        $other = $this->order($this->member('grace@example.com', 'Grace'));
        $this->logInAs($this->customer);
        $response = $this->get('account');
        $body = (string) $response->getBody();

        $this->assertStringContainsString('no-store', (string) $response->getHeader('Cache-Control'));
        $this->assertStringContainsString('parts/account/client/account.css', $body);
        $this->assertSame(1, substr_count($body, '<h1'));
        $this->assertMatchesRegularExpression(
            '#href="/account/?" aria-current="page">.*?<span class="silvershop-account-nav__text">Dashboard</span>#s',
            $body
        );
        $this->assertMatchesRegularExpression('#Past Orders</span>\s*<span class="[^"]*__badge">2</span>#', $body);
        $this->assertMatchesRegularExpression('#Address Book</span>\s*<span class="[^"]*__badge">0</span>#', $body);
        $this->assertStringContainsString('Welcome back, Ada', $body);
        $this->assertStringContainsString('class="silvershop-account-order-card__head"', $body, 'the newest order');
        $this->assertStringContainsString('This order was cancelled.', $body, 'its progress: cancelled');
        $this->assertMatchesRegularExpression('#line__title">Mug</p>#', $body, 'what was ordered, by name');
        $this->assertStringContainsString('Security/logout', $body);

        $this->assertStringContainsString('href="/account/order/' . $newer->ID . '"', $body, 'not the thank-you page');
        $this->assertStringContainsString('href="/account/order/' . $older->ID . '"', $body);
        $this->assertStringNotContainsString('order/' . $other->ID . '"', $body);
        $this->assertLessThan(strpos($body, 'order/' . $older->ID), strpos($body, 'order/' . $newer->ID), 'newest');
        $this->assertMatchesRegularExpression('#silvershop-account-orders__items">\d+</td>#', $body, 'items');
        $this->assertStringContainsString('<time datetime="2026-12-01">', $body);
        $this->assertStringContainsString('>Cancelled</span>', $body);
        $this->assertStringContainsString('>Being prepared, still to pay $25.00</span>', $body, 'on invoice');
        $this->assertStringNotContainsString('>Unpaid<', $body);
    }

    public function testNoOrdersYet(): void
    {
        $this->logInAs($this->customer);
        $body = $this->page('account');

        $this->assertStringContainsString('No orders yet.', $body);
        $this->assertStringContainsString('>To the shop</a>', $body);
    }

    public function testTenOrdersToAPage(): void
    {
        foreach (range(1, 12) as $day) {
            $this->order($this->customer, ['Placed' => sprintf('2026-11-%02d 10:00:00', $day)]);
        }
        $this->logInAs($this->customer);

        $first = $this->page('account');
        $this->assertSame(10, substr_count($first, 'class="silvershop-account-orders__row"'));
        $this->assertStringContainsString('Page 1 of 2', $first);
        $this->assertStringContainsString('rel="next"', $first);
        $this->assertStringContainsString('<time datetime="2026-11-12">', $first);

        $second = $this->page('account?start=10');
        $this->assertSame(2, substr_count($second, 'class="silvershop-account-orders__row"'));
        $this->assertStringContainsString('<time datetime="2026-11-01">', $second);
        $this->assertStringContainsString('rel="prev"', $second);
    }

    public function testAnotherCustomersOrderIsRefused(): void
    {
        $other = $this->order($this->member('grace@example.com', 'Grace'));
        $this->logInAs($this->customer);

        $this->assertSame(404, $this->get('account/order/' . $other->ID)->getStatusCode());
        $this->post('account/ActionsForm', ['OrderID' => $other->ID, 'action_docancel' => '1']);
        $this->assertSame('Unpaid', Order::get()->byID($other->ID)->Status);
    }

    public function testAnOrderOnInvoice(): void
    {
        $order = $this->order($this->customer, ['Notes' => 'Ring twice']);
        $this->logInAs($this->customer);
        $response = $this->get('account/order/' . $order->ID);
        $body = (string) $response->getBody();

        $this->assertStringContainsString('no-store', (string) $response->getHeader('Cache-Control'));
        $this->assertStringContainsString('<title>Order ' . $order->Reference . '</title>', $body);
        $this->assertMatchesRegularExpression('#<h1[^>]*>Order ' . $order->Reference . '</h1>#', $body);
        $this->assertSame(1, substr_count($body, '<h1'));
        $this->assertStringContainsString('>Being prepared, still to pay $20.00</span>', $body);
        $this->assertStringNotContainsString('aria-current="page"', $body, 'an order is not a page of the menu');
        $this->assertStringContainsString('All orders</a>', $body);
        $this->assertMatchesRegularExpression('#line__title">Mug</p>#', $body);
        $this->assertStringContainsString('<dt>Order notes</dt><dd>Ring twice</dd>', $body);
        $this->assertStringNotContainsString('action_dopayment', $body, 'nothing to pay online');
        $this->assertStringContainsString('name="action_docancel"', $body);
        $this->assertMatchesRegularExpression('#<details class="silvershop-order-cancel__confirm">\s*<summary#', $body);
    }

    public function testAnUnpaidOrderCanBePaidWithTheMethodsOfTheCheckout(): void
    {
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual', 'Dummy']);
        $order = $this->order($this->customer, [], 'Void', 'Dummy');
        $this->logInAs($this->customer);

        $list = $this->page('account');
        $this->assertStringContainsString('>Waiting for payment</span>', $list);
        $this->assertStringContainsString('href="/account/order/' . $order->ID . '#silvershop-order-pay"', $list);

        $body = $this->page('account/order/' . $order->ID);
        $this->assertStringContainsString('id="silvershop-order-pay"', $body);
        $this->assertStringContainsString('class="silvershop-checkout-option"', $body);
        $this->assertStringNotContainsString('value="Manual"', $body);
        $this->assertMatchesRegularExpression('#<button[^>]*name="action_dopayment"[^>]*>Pay \$20\.00<#', $body);
        $this->assertSame(1, substr_count($body, 'name="action_dopayment"'));
        $this->assertSame(1, substr_count($body, 'name="action_docancel"'), 'cancelling is its own form');
        $this->assertStringContainsString('parts/checkout/client/checkout.js', $body);
    }

    public function testWithoutAnOnlineMethodTheCustomerIsToldToContactTheShop(): void
    {
        $order = $this->order($this->customer, [], 'Void', 'Dummy');
        $this->logInAs($this->customer);

        $body = $this->page('account/order/' . $order->ID);
        $this->assertStringContainsString('Contact us to pay for your order', $body);
        $this->assertStringNotContainsString('action_dopayment', $body);
    }

    public function testAPaymentBeingConfirmedCannotBePaidTwice(): void
    {
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Dummy']);
        $order = $this->order($this->customer, [], 'PendingPurchase', 'Dummy');
        $this->logInAs($this->customer);

        $body = $this->page('account/order/' . $order->ID);
        $this->assertStringContainsString('>Waiting for confirmation</span>', $body);
        $this->assertStringNotContainsString('action_dopayment', $body);
    }

    public function testCancellingAsksFirstAndSaysSoAfterwards(): void
    {
        $order = $this->order($this->customer);
        $this->logInAs($this->customer);
        $body = $this->page('account/order/' . $order->ID);
        preg_match('#<form[^>]*id="silvershop-order-cancel-form"[^>]*>#', $body, $tag);
        $this->assertNotEmpty($tag, 'the cancel form');
        preg_match('#action="([^"]+)"#', $tag[0], $form);

        $response = $this->post($form[1], ['OrderID' => $order->ID, 'action_docancel' => '1']);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/account/order/' . $order->ID, (string) $response->getHeader('Location'));
        $this->assertSame('MemberCancelled', Order::get()->byID($order->ID)->Status);

        $body = $this->page('account/order/' . $order->ID);
        $this->assertStringContainsString('role="status">The order has been cancelled.</p>', $body);
        $this->assertStringContainsString('>Cancelled</span>', $body);
        $this->assertStringNotContainsString('action_docancel', $body);
        $again = $this->page('account/order/' . $order->ID);
        $this->assertStringNotContainsString('The order has been cancelled.', $again, 'once');
    }

    public function testModuleBlocksShowWhatTheModuleKnows(): void
    {
        $order = $this->order($this->customer, [
            'Status' => 'Sent',
            'StubTracking' => '3SABC123',
            'StubInvoice' => 'F-2026-7',
            'StubWithdrawal' => 'open',
        ]);
        $this->logInAs($this->customer);
        $body = $this->page('account/order/' . $order->ID);

        $this->assertStringContainsString('>On its way</span>', $body);
        $this->assertStringContainsString('Track and trace code: 3SABC123', $body);
        $this->assertStringContainsString('href="https://track.example.com/3SABC123"', $body);
        $this->assertMatchesRegularExpression(
            '#<header class="silvershop-order-head">.*Invoice \(PDF\)</a>.*</header>#s',
            $body,
            'the invoice is a button in the head'
        );
        $this->assertStringContainsString('href="/withdraw/' . $order->ID . '">Withdraw from my purchase</a>', $body);
        $this->assertStringContainsString('until the end of 24 December 2026', $body);
        $this->assertLessThan(strpos($body, 'silvershop-order-lines'), strpos($body, 'Track and trace'), 'on top');
        $this->assertStringNotContainsString('silvershop-order-downloads', $body, 'downloads is not installed');
        $this->assertStringNotContainsString('silvershop-order-courses', $body, 'courses is not installed');
        $this->assertStringNotContainsString('silvershop-order-pickup', $body);

        Config::modify()->set(AccountPart::class, 'blocks', ['tracking' => false]);
        $this->assertStringNotContainsString('3SABC123', $this->page('account/order/' . $order->ID), 'left out');
    }

    public function testABlockWithNothingToShowLeavesNothing(): void
    {
        $order = $this->order($this->customer);
        $this->logInAs($this->customer);
        $body = $this->page('account/order/' . $order->ID);

        $this->assertStringNotContainsString('silvershop-order-tracking', $body);
        $this->assertStringNotContainsString('silvershop-order-invoice', $body);
        $this->assertStringNotContainsString('silvershop-order-withdrawal', $body);
    }

    public function testAnOrderToPickUpSaysWhenAndWhere(): void
    {
        $order = $this->order($this->customer, [
            'Status' => 'Paid',
            'Paid' => self::PLACED,
            'StubPickup' => true,
            'StubReady' => true,
            'StubMoment' => 'Friday 11 December 2026 · 09:00–12:00',
        ], 'Captured');
        $this->logInAs($this->customer);
        // The dash between two times is kept together with them.
        $body = str_replace("\u{2060}", '', $this->page('account/order/' . $order->ID));

        $this->assertStringContainsString('>Ready for pick-up</span>', $body);
        $this->assertStringContainsString('Your order is ready to be picked up.', $body);
        $this->assertStringContainsString('Chosen time: Friday 11 December 2026, 09:00–12:00', $body);
        $this->assertStringContainsString('<strong>The shop</strong><br>Kerkstraat 1', $body);
        $this->assertStringNotContainsString('<dt>Delivery address</dt>', $body);
        $this->assertStringNotContainsString('Track and trace', $body);
    }

    public function testAWithdrawnOrderSaysSo(): void
    {
        $order = $this->order($this->customer, ['StubWithdrawal' => 'withdrawn']);
        $this->logInAs($this->customer);
        $body = $this->page('account/order/' . $order->ID);

        $this->assertStringContainsString('>Withdrawn</span>', $body);
        $this->assertStringContainsString('Withdrawn on 12 December 2026.', $body);
        $this->assertStringNotContainsString('href="/withdraw/', $body);

        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual', 'Dummy']);
        $unpaid = $this->order($this->customer, ['StubWithdrawal' => 'withdrawn'], 'Void', 'Dummy');
        $this->assertStringNotContainsString('action_dopayment', $this->page('account/order/' . $unpaid->ID));
    }

    public function testAModulesPageIsShownInTheFrame(): void
    {
        Config::modify()->merge(AccountPart::class, 'menu', ['stubpage' => [
            'sort' => 60,
            'when' => 'StubPageLink',
            'title' => 'Saved things',
            'template' => 'App/Account/StubPage',
        ]]);
        $this->logInAs($this->customer);

        $menu = $this->page('account');
        $this->assertStringContainsString('>Saved things</span>', $menu);
        $this->assertStringNotContainsString('Wishlist', $menu, 'not installed');

        $body = $this->page('account/stubpage');
        $this->assertStringContainsString('<title>Saved things</title>', $body);
        $this->assertMatchesRegularExpression('#<h1[^>]*>Saved things</h1>#', $body);
        $this->assertStringContainsString('<p class="stub-page">Three things saved</p>', $body);
        $this->assertMatchesRegularExpression(
            '#aria-current="page">\s*<span class="silvershop-account-nav__text">Saved things</span>#',
            $body
        );
    }

    public function testAGuestsLinkShowsTheOrderFromTheNextDay(): void
    {
        $order = $this->order(null, ['StubInvoice' => 'F-2026-8']);
        $this->becomeAnotherVisitor();
        $link = $order->ConfirmationLink();
        $this->assertStringContainsString('?t=', $link);

        $this->assertStringContainsString('<title>Thank you for your order</title>', $this->page($link), 'that day');

        DBDatetime::set_mock_now('2026-12-12 09:00:00');
        $body = $this->page($link);
        $this->assertStringContainsString(
            '<title>Order ' . $order->Reference . ': Being prepared, still to pay $20.00</title>',
            $body
        );
        $this->assertStringContainsString(
            'href="/invoicing/invoice/7/pdf?t=' . $order->GuestToken . '"',
            $body,
            'a guest can open the invoice'
        );

        $this->assertSame(404, $this->get('checkout/complete/' . $order->ID . '?t=wrong')->getStatusCode());
        $this->assertSame(404, $this->get('checkout/complete/' . $order->ID)->getStatusCode());
    }

    public function testTheThankYouPageHasTheWithdrawalButton(): void
    {
        $order = $this->order(null, ['StubWithdrawal' => 'open']);
        $this->becomeAnotherVisitor();
        $body = $this->page($order->ConfirmationLink());

        $this->assertStringContainsString('class="silvershop-ui-button" href="/withdraw/' . $order->ID . '"', $body);
        $this->assertStringContainsString('until the end of 24 December 2026', $body);
    }

    public function testAGuestsOrderPageOnlyForTheBrowserThatPlacedIt(): void
    {
        $order = $this->order(null, ['StubInvoice' => 'F-2026-9']);
        $this->becomeAnotherVisitor();
        $this->assertSame(404, $this->get('checkout/order/' . $order->ID)->getStatusCode());

        $this->session()->set('OrderManipulation.historicalorders', [$order->ID => $order->ID]);
        $response = $this->get('checkout/order/' . $order->ID);
        $body = (string) $response->getBody();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('no-store', (string) $response->getHeader('Cache-Control'));
        $this->assertStringContainsString('silvershop-order-guest', $body);
        $this->assertMatchesRegularExpression('#<h1[^>]*>Order ' . $order->Reference . '</h1>#', $body);
        $this->assertStringContainsString('>Being prepared, still to pay $20.00</span>', $body);
        $this->assertStringContainsString('/invoicing/invoice/7/pdf?t=' . $order->GuestToken, $body);
        $this->assertStringNotContainsString('All orders', $body, 'no account');
        $this->assertStringNotContainsString('silvershop-account-menu', $body);
    }
}
