<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Account;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Model\Product\OrderItem;
use SilverShop\Page\AccountPage;
use SilverShop\Page\AccountPageController;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Account\AccountPart;
use SilverShop\StorefrontComponents\Confirmation\ConfirmationPart;
use SilverShop\StorefrontComponents\Tests\Account\Stub\AccountModuleStub;
use SilverShop\StorefrontComponents\Tests\Account\Stub\OrderBlocksStub;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\OrderModulesStub;
use SilverShop\StorefrontComponents\Tests\Confirmation\Stub\OrderFulfilmentStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * A shop with an account page, a customer and a way to place orders for the account part's tests.
 */
abstract class AccountTestCase extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $required_extensions = [
        Order::class => [OrderModulesStub::class, OrderBlocksStub::class, OrderFulfilmentStub::class],
        AccountPageController::class => [AccountModuleStub::class],
    ];

    protected const PLACED = '2026-12-10 12:06:00';

    protected const PASSWORD = 'Correct horse battery 42!';

    protected Member $customer;

    protected Product $mug;

    protected Product $plate;

    protected function setUp(): void
    {
        parent::setUp();
        DBDatetime::set_mock_now(self::PLACED);
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual']);
        SSViewer::set_themes([
            '$public',
            AccountPart::THEME,
            ConfirmationPart::THEME,
            'silvershop-suite/storefront-components:/tests/php/Account/theme',
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);
        $pages = [AccountPage::class => 'account', CartPage::class => 'cart', CheckoutPage::class => 'checkout'];
        foreach ($pages as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
        $this->mug = $this->product('Mug', 10);
        $this->plate = $this->product('Plate', 5);
        $this->customer = $this->member('ada@example.com', 'Ada');
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    protected function member(string $email, string $name): Member
    {
        $member = Member::create([
            'FirstName' => $name,
            'Surname' => 'Lovelace',
            'Email' => $email,
            'Password' => self::PASSWORD,
        ]);
        $member->write();

        return $member;
    }

    protected function address(?Member $member = null, string $street = 'Damrak 1'): Address
    {
        $address = Address::create([
            'Address' => $street,
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
            'Country' => 'NL',
            'MemberID' => $member?->ID ?? 0,
        ]);
        $address->write();

        return $address;
    }

    /**
     * A placed order: two mugs (and a plate when asked), with a payment in this status.
     *
     * @param array<string, mixed> $fields
     */
    protected function order(
        ?Member $member,
        array $fields = [],
        string $paymentStatus = 'Authorized',
        string $gateway = 'Manual',
        bool $withPlate = false
    ): Order {
        $address = $this->address();
        $order = Order::create();
        $order->update($fields + [
            'Status' => 'Unpaid',
            'Placed' => self::PLACED,
            'FirstName' => 'Ada',
            'Surname' => 'Lovelace',
            'Email' => $member?->Email ?? 'guest@example.com',
            'MemberID' => $member?->ID ?? 0,
            'ShippingAddressID' => $address->ID,
            'BillingAddressID' => $address->ID,
        ]);
        $order->write();
        $total = 0;
        foreach ($withPlate ? [[$this->mug, 2], [$this->plate, 1]] : [[$this->mug, 2]] as [$product, $quantity]) {
            OrderItem::create([
                'OrderID' => $order->ID,
                'ProductID' => $product->ID,
                'ProductVersion' => $product->Version,
                'Quantity' => $quantity,
                'UnitPrice' => $product->BasePrice,
                'CalculatedTotal' => $quantity * $product->BasePrice,
            ])->write();
            $total += $quantity * $product->BasePrice;
        }
        $order->SubTotal = $total;
        $order->Total = $total;
        $order->write();
        Payment::create([
            'Gateway' => $gateway,
            'Status' => $paymentStatus,
            'MoneyAmount' => $order->Total,
            'MoneyCurrency' => 'USD',
            'OrderID' => $order->ID,
        ])->write();

        return Order::get()->byID($order->ID);
    }

    protected function page(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    protected function becomeAnotherVisitor(): void
    {
        ShoppingCart::singleton()->clear(false);
        $this->logOut();
        $this->session()->clearAll();
    }

    private function product(string $title, float $price): Product
    {
        $product = Product::create(['Title' => $title, 'URLSegment' => strtolower($title), 'BasePrice' => $price]);
        $product->write();
        $product->publishSingle();

        return $product;
    }
}
