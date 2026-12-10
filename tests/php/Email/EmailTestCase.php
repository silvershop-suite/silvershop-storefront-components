<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use SilverShop\Checkout\OrderEmailNotifier;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Model\Product\OrderItem;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Email\EmailPart;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\i18n\i18n;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\View\SSViewer;

/**
 * Sends core's emails of an order and reads what the customer gets.
 */
abstract class EmailTestCase extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected const PLACED = '2026-12-10 12:06:00';

    /** Paid online. */
    protected const PAID = ['Status' => 'Paid', 'Paid' => self::PLACED, 'ReceiptSent' => self::PLACED];

    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate('EmailTest');
        i18n::set_locale('en_US');
        Config::modify()->set(Payment::class, 'allowed_gateways', ['Manual', 'Dummy']);
        Config::modify()->set(Email::class, 'admin_email', 'shop@example.com');
        SSViewer::set_themes(['$public', EmailPart::THEME, '$default']);
        foreach ([CartPage::class => 'cart', CheckoutPage::class => 'checkout'] as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
        $config = SiteConfig::current_site_config();
        $config->Title = 'The Example Shop';
        $config->write();
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    /**
     * A placed order of two mugs with a payment in this status; no payment at all without a status.
     *
     * @param array<string, mixed> $fields of the order
     * @param array<int, array<string, mixed>> $lines of the order's lines, with Title and UnitPrice
     */
    protected function order(
        string $payment = 'Captured',
        array $fields = self::PAID,
        array $lines = [['Title' => 'Mug', 'UnitPrice' => 10, 'Quantity' => 2]],
        string $gateway = 'Dummy'
    ): Order {
        $address = $this->address();
        $order = Order::create(['Status' => 'Cart']);
        $order->write();
        $total = 0.0;
        foreach ($lines as $line) {
            $line += ['UnitPrice' => 10, 'Quantity' => 1];
            $product = Product::create(['Title' => $line['Title'], 'BasePrice' => $line['UnitPrice']]);
            $product->ImageID = $line['ImageID'] ?? 0;
            $product->InternalItemID = $line['Code'] ?? '';
            $product->write();
            $product->publishSingle();
            unset($line['Title'], $line['ImageID'], $line['Code']);
            $class = $line['ClassName'] ?? OrderItem::class;
            $class::create($line + ['ProductID' => $product->ID, 'OrderID' => $order->ID])->write();
            $total += $line['UnitPrice'] * $line['Quantity'];
        }
        $order->update($fields + [
            'Status' => 'Unpaid',
            'Placed' => self::PLACED,
            'FirstName' => 'Ada',
            'Surname' => 'Lovelace',
            'Email' => 'ada@example.com',
            'Locale' => 'en_US',
            'Total' => $total,
            'ShippingAddressID' => $address->ID,
            'BillingAddressID' => $address->ID,
            // So that nothing is sent before the test does.
            'ReceiptSent' => self::PLACED,
        ]);
        $order->write();
        if ($payment !== '') {
            Payment::create([
                'Gateway' => $gateway,
                'Status' => $payment,
                'MoneyAmount' => $fields['StubPaid'] ?? $order->Total,
                'MoneyCurrency' => 'USD',
                'OrderID' => $order->ID,
            ])->write();
        }
        $this->clearEmails();

        return Order::get()->byID($order->ID);
    }

    /**
     * @param array<string, mixed> $fields
     */
    protected function address(array $fields = []): Address
    {
        $address = Address::create($fields + [
            'Address' => 'Damrak 1',
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
            'Country' => 'NL',
        ]);
        $address->write();

        return $address;
    }

    protected function image(
        string $name = 'photo.png',
        int $width = 300,
        int $height = 200,
        bool $publish = true
    ): Image {
        $canvas = imagecreatetruecolor($width, $height);
        ob_start();
        str_ends_with($name, '.webp') ? imagewebp($canvas) : imagepng($canvas);
        $image = Image::create();
        $image->setFromString((string) ob_get_clean(), $name);
        $image->write();
        if ($publish) {
            $image->publishSingle();
        }

        return $image;
    }

    /**
     * What core sends: HtmlContent, PlainContent, AttachedFiles.
     *
     * @return array<string, mixed>
     */
    protected function send(Order $order, string $kind = 'Receipt'): array
    {
        $this->clearEmails();
        $method = 'send' . $kind;
        $this->assertTrue(OrderEmailNotifier::create($order)->$method());
        $email = $this->findEmail('/.+/');
        $this->assertIsArray($email);

        return $email;
    }

    protected function html(Order $order): string
    {
        return (string) $this->send($order)['HtmlContent'];
    }

    protected function plain(Order $order): string
    {
        return (string) $this->send($order)['PlainContent'];
    }

    /**
     * The words of the HTML email, as somebody reads them: each cell and paragraph on its own line.
     */
    protected function words(string $html): string
    {
        $html = (string) preg_replace('#<head>.*?</head>|<!--.*?-->|<div style="display:none.*?</div>#s', '', $html);
        $html = (string) preg_replace('#<br>|<p\b[^>]*>|</(td|p|div|h1|h2|tr)>#', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s*\n\s*/', "\n", str_replace("\u{a0}", ' ', $text)));
    }

    /**
     * Both versions say this, and the plain one without any markup.
     */
    protected function assertBothSay(string $text, Order $order): void
    {
        $email = $this->send($order);
        $this->assertStringContainsString($text, $this->words((string) $email['HtmlContent']), 'HTML');
        $this->assertStringContainsString($text, (string) $email['PlainContent'], 'plain text');
    }

    protected function assertNeitherSays(string $text, Order $order): void
    {
        $email = $this->send($order);
        $this->assertStringNotContainsString($text, $this->words((string) $email['HtmlContent']), 'HTML');
        $this->assertStringNotContainsString($text, (string) $email['PlainContent'], 'plain text');
    }
}
