<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use SilverShop\Model\Order;
use SilverShop\OrderConfirmation\Extension\OrderConfirmationExtension;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CheckoutPage;
use SilverStripe\Control\Director;
use SilverStripe\Security\Member;

/**
 * The email in a shop with only core: nothing is promised that the shop doesn't do.
 */
class OrderEmailCoreTest extends EmailTestCase
{
    protected static $illegal_extensions = [
        Order::class => [
            OrderConfirmationExtension::class,
            'SilverShop\\Shipping\\Extension\\OrderShippingExtension',
            'SilverShop\\Shipping\\ShippingFrameworkOrderExtension',
        ],
    ];

    public function testAPaidOrder(): void
    {
        $order = $this->order();
        $this->assertFalse($order->hasMethod('ConfirmationLink'));
        $email = $this->send($order);
        $number = (string) $order->Reference;

        $this->assertSame(implode("\n", [
            'The Example Shop',
            '✓',
            'Thank you for your order',
            'Hello Ada, we have received your order and your payment.',
            'Order number',
            $number,
            'Ordered on',
            'December 10, 2026',
            'What happens next',
            '1',
            'We prepare your order.',
            'Order summary  2 items',
            'Mug',
            'Quantity: 2, $10.00 each',
            '$20.00',
            'Sub-total',
            '$20.00',
            'Total',
            '$20.00',
            'Paid with Dummy',
            '$20.00',
            'Details',
            'Delivery address',
            'Damrak 1',
            'Amsterdam',
            'NH',
            '1012 LG',
            'NL',
            'Contact',
            'Ada Lovelace',
            'ada@example.com',
            'Billing address',
            'Same as the delivery address',
            'Questions',
            'Email shop@example.com and mention the order number.',
            'The Example Shop',
        ]), $this->words($email['HtmlContent']));

        $this->assertSame(<<<TEXT
            Thank you for your order

            Hello Ada, we have received your order and your payment.

            Order number: $number
            Ordered on: December 10, 2026

            WHAT HAPPENS NEXT
            1. We prepare your order.

            ORDER SUMMARY (2 ITEMS)
            Mug: \$20.00
            Quantity: 2, \$10.00 each

            Sub-total: \$20.00

            Total: \$20.00
            Paid with Dummy: \$20.00

            DETAILS
            Delivery address:
            Damrak 1
            Amsterdam
            NH
            1012 LG
            NL

            Contact:
            Ada Lovelace
            ada@example.com

            Billing address:
            Same as the delivery address

            QUESTIONS
            Email shop@example.com and mention the order number.

            --
            The Example Shop
            TEXT . "\n" . Director::absoluteBaseURL(), $email['PlainContent']);
    }

    /**
     * Core only shows an order in the browser that placed it, or after signing in.
     */
    public function testALinkOnlyForWhoCanOpenIt(): void
    {
        $page = AccountPage::create(['Title' => 'Account', 'URLSegment' => 'account']);
        $page->write();
        $page->publishSingle();
        $this->assertNeitherSays('View the order', $this->order());

        $member = Member::create(['Email' => 'ada@example.com', 'FirstName' => 'Ada']);
        $member->write();
        $order = $this->order('Captured', self::PAID + ['MemberID' => $member->ID]);
        $this->assertStringContainsString(
            'View the order: ' . Director::absoluteBaseURL() . '/account/order/' . $order->ID . "\n",
            $this->plain($order)
        );
    }

    public function testAnOrderWithoutAName(): void
    {
        $this->assertBothSay("\nWe have received your order.\n", $this->order('', ['FirstName' => '']));
        $this->assertBothSay(
            "\nWe have received your order and your payment.\n",
            $this->order('Captured', self::PAID + ['FirstName' => ''])
        );
    }

    public function testAShopWithoutACheckoutPage(): void
    {
        $order = $this->order();
        CheckoutPage::get()->first()->doArchive();

        $this->assertBothSay('Thank you for your order', $order);
    }
}
