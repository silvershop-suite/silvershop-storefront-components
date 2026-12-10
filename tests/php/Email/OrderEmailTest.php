<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\Model\Modifiers\OrderModifier;
use SilverShop\Model\Variation\AttributeType;
use SilverShop\Model\Variation\AttributeValue;
use SilverShop\Model\Variation\OrderItem as VariationItem;
use SilverShop\Model\Variation\Variation;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\Shipping\Model\ShippingMethod;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverShop\StorefrontComponents\Email\EmailPart;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\OrderModulesStub;
use SilverShop\StorefrontComponents\Tests\Confirmation\Stub\OrderFulfilmentStub;
use SilverShop\StorefrontComponents\Tests\Email\Stub\EmailLineStub;
use SilverShop\StorefrontComponents\Tests\Email\Stub\EmailOrderStub;
use SilverShop\StorefrontComponents\Tests\Email\Stub\EmailProductStub;
use SilverShop\StorefrontComponents\Tests\Email\Stub\StoreProfileStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\MeasureLineStub;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Director;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\i18n\i18n;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Security\Member;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\View\SSViewer;
use Symfony\Component\Yaml\Yaml;

/**
 * Core's confirmation and receipt with the part on, in a shop with the suite's modules.
 */
class OrderEmailTest extends EmailTestCase
{
    protected static $required_extensions = [
        Order::class => [OrderModulesStub::class, OrderFulfilmentStub::class, EmailOrderStub::class],
        OrderItem::class => [EmailLineStub::class, MeasureLineStub::class],
        Product::class => [EmailProductStub::class],
        SiteConfig::class => [StoreProfileStub::class],
    ];

    private const MOMENT = 'Friday 11 December 2026 · 09:00–12:00';

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', '$default']);
        $email = $this->send($this->order());

        $this->assertStringContainsString('silvershop-email--receipt', $email['HtmlContent'], "core's own template");
        $this->assertStringNotContainsString('silvershop-canvas', $email['HtmlContent']);
        $this->assertStringContainsString('Unit Price', $email['PlainContent']);
    }

    public function testBothEmailsOfCoreUseItAlsoWhenTheOrderIsStillToBePaid(): void
    {
        foreach ([$this->order(), $this->order('', [])] as $order) {
            foreach (['Confirmation', 'Receipt'] as $kind) {
                $email = $this->send($order, $kind);
                $this->assertSame('ada@example.com', $email['To']);
                $this->assertStringContainsString('Thank you for your order', $this->words($email['HtmlContent']));
                $this->assertStringStartsWith('Thank you for your order', $email['PlainContent']);
                $this->assertStringContainsString('#' . $order->Reference, $email['Subject'], "core's subject");
            }
        }
    }

    /**
     * Core sends the receipt in the middle of saving the order.
     */
    public function testTheReceiptOfAnOrderThatBecomesPaid(): void
    {
        $order = $this->order('Captured', ['ReceiptSent' => null]);
        $order->Status = 'Paid';
        $order->write();
        $receipt = $this->findEmail('ada@example.com');
        $this->assertIsArray($receipt);
        $this->assertStringContainsString('we have received your order and your payment.', $receipt['PlainContent']);
        $this->assertStringContainsString('Paid with Dummy: $20.00', $receipt['PlainContent']);
        $this->assertStringContainsString('and your payment.', $this->words($receipt['HtmlContent']));
        $this->assertTrue(Order::get()->byID($order->ID)->IsPaid());
    }

    public function testASecondEmailSaysWhatIsTrueThen(): void
    {
        $order = $this->order('', []);
        $this->assertStringContainsString('Still to pay: $20.00', $this->plain($order));

        Payment::create([
            'Gateway' => 'Dummy',
            'Status' => 'Captured',
            'MoneyAmount' => 20,
            'MoneyCurrency' => 'USD',
            'OrderID' => $order->ID,
        ])->write();
        $this->assertBothSay('Paid with Dummy', $order);
        $this->assertNeitherSays('Still to pay', $order);
    }

    public function testTheOrderOfTheEmail(): void
    {
        $this->shopText('<p>We love your taste.</p>');
        $order = $this->order('Captured', self::PAID + ['StubWithdrawal' => 'open', 'StubDownload' => 'Manual']);
        $this->shipWith($order);
        $expected = [
            'Thank you for your order',
            'Hello Ada, we have received your order and your payment.',
            (string) $order->Reference,
            'December 10, 2026',
            'Manual',
            'We prepare your order.',
            'View the order',
            'Mug',
            'Total',
            'Paid with Dummy',
            'Delivery address',
            'ada@example.com',
            'Same as the delivery address',
            'We love your taste.',
            'You can withdraw until 14 days',
            'shop@example.com',
            'The Example Shop',
        ];
        $email = $this->send($order);
        $html = $this->words($email['HtmlContent']);
        $this->assertStringStartsWith('The Example Shop', $html);
        foreach ([$html, (string) $email['PlainContent']] as $text) {
            $place = 0;
            foreach ($expected as $words) {
                $next = strpos($text, $words, $place);
                $this->assertNotFalse($next, $words . ' comes later in: ' . $text);
                $place = (int) $next;
            }
        }
    }

    public function testRealHeadingsAndTheLanguage(): void
    {
        $html = $this->html($this->order('Captured', self::PAID + ['StubWithdrawal' => 'open']));

        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<html lang="en-US"#', $html);
        preg_match_all('#<h2[^>]*>(.*?)</h2>#', $html, $titles);
        $titles = array_map(fn (string $title): string => $this->words($title), $titles[1]);
        $this->assertSame(['What happens next', 'Order summary  2 items', 'Details', 'Returns', 'Questions'], $titles);
        $this->assertDoesNotMatchRegularExpression('/<(svg|script|link|form)\b/', $html);
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<int, string> $steps
     */
    #[DataProvider('provideDeliveries')]
    public function testDelivery(array $fields, bool $method, array $steps, string $details): void
    {
        $order = $this->order('Captured', self::PAID + $fields);
        if ($method) {
            $this->shipWith($order);
        }
        $email = $this->send($order);
        $plain = (string) $email['PlainContent'];
        $words = $this->words($email['HtmlContent']);

        $numbered = $numberedHtml = '';
        foreach ($steps as $i => $step) {
            $numbered .= "\n" . ($i + 1) . '. ' . $step;
            $numberedHtml .= "\n" . ($i + 1) . "\n" . $step;
        }
        $this->assertStringContainsString('WHAT HAPPENS NEXT' . $numbered . "\n\n", $plain);
        $this->assertStringContainsString('What happens next' . $numberedHtml . "\n", $words);
        if ($details !== '') {
            [$label, $value] = explode("\n", $details, 2);
            $route = "\nDirections: https://maps.example.com/?to=Kerkstraat%201&mode=walk";
            $value = str_replace("\nDirections", $route, $value);
            $this->assertStringContainsString("$label:\n$value\n\n", $plain);
            $this->assertStringContainsString("Details\n$details\n", $words);
        }
        $this->assertStringNotContainsString("\u{2060}", $email['HtmlContent'] . $plain, 'not every program knows it');
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: bool, 2: array<int, string>, 3: string}>
     */
    public static function provideDeliveries(): array
    {
        $prepare = 'We prepare your order.';
        $nice = 'Friday 11 December 2026, 09:00–12:00';
        $store = "The shop\nKerkstraat 1";

        return [
            'nothing known' => [[], false, [$prepare], ''],
            'without a time' => [
                [],
                true,
                [$prepare, 'We send it to the delivery address.'],
                "Delivery\nPost\n1 to 2 working days",
            ],
            'at a chosen time' => [
                ['StubMoment' => self::MOMENT],
                true,
                [$prepare, "We deliver it on $nice."],
                "Delivery\nPost\n$nice",
            ],
            'as soon as possible' => [
                ['StubMoment' => 'asap'],
                true,
                [$prepare, 'We deliver it as soon as possible.'],
                "Delivery\nPost\nAs soon as possible",
            ],
            'pick-up at a chosen time' => [
                ['StubMoment' => self::MOMENT, 'StubPickup' => true],
                true,
                [$prepare, "You can pick it up on $nice."],
                "Pick-up\n$nice\n$store\nDirections",
            ],
            'pick-up without a time' => [
                ['StubPickup' => true],
                true,
                [$prepare, 'We send an email when it is ready to be picked up.'],
                "Pick-up\n$store\nDirections",
            ],
        ];
    }

    public function testAPickUpHasTheRouteAndNoDeliveryAddress(): void
    {
        $order = $this->order('Captured', self::PAID + ['StubPickup' => true]);
        $email = $this->send($order);

        $this->assertNeitherSays('Delivery address', $order);
        $this->assertStringContainsString(
            'href="https://maps.example.com/?to=Kerkstraat%201&amp;mode=walk"',
            $email['HtmlContent']
        );
        $this->assertStringContainsString(
            'Directions: https://maps.example.com/?to=Kerkstraat%201&mode=walk',
            $email['PlainContent']
        );
    }

    public function testOnlyDownloadsHaveLinksAndNoDelivery(): void
    {
        $fields = self::PAID + ['StubDownload' => 'Manual <pdf>'];
        $order = $this->order('Captured', $fields, [['Title' => 'Course', 'Code' => 'download']]);
        $this->shipWith($order);
        $email = $this->send($order);
        $link = Director::absoluteBaseURL() . '/download/7?t=x&o=1';
        $this->assertStringContainsString("DOWNLOADS\nManual <pdf>: $link\n", $email['PlainContent']);
        $this->assertStringContainsString('href="' . htmlspecialchars($link) . '"', $email['HtmlContent']);
        $this->assertStringContainsString("Details\nContact\n", $this->words($email['HtmlContent']));
        foreach (['hat happens next', 'Delivery', 'We prepare'] as $words) {
            $this->assertNeitherSays($words, $order);
        }
        $this->assertBothSay('Damrak 1', $order);

        $order->StubDownload = '';
        $this->assertNeitherSays('Downloads', $order);

        $both = $this->order('Captured', $fields, [['Title' => 'Course', 'Code' => 'download'], ['Title' => 'Mug']]);
        $this->assertBothSay('We prepare your order.', $both);
        $this->assertBothSay('Delivery address', $both);
    }

    public function testABusinessOrderAsAGiftWithNotes(): void
    {
        $order = $this->order('Authorized', [
            'BillingAddressID' => $this->address(['Company' => 'Example & Sons', 'Address' => 'Dam 2'])->ID,
            'VATNumber' => 'NL123456789B01',
            'IsGift' => true,
            'GiftMessage' => "Enjoy <3\nAda",
            'Notes' => "Ring twice & wait\n\nThanks",
        ], gateway: 'Manual');
        $words = $this->words($this->html($order));
        $this->assertStringContainsString("Gift\n“Enjoy <3\nAda”\nContact\nAda Lovelace\nExample & Sons\n", $words);
        $this->assertStringContainsString(
            "VAT number: NL123456789B01\nBilling address\nExample & Sons\nDam 2\n",
            $words
        );

        $plain = $this->plain($order);
        $this->assertStringContainsString("Gift:\n“Enjoy <3\nAda”\n\nContact:\nAda Lovelace\nExample & Sons\n", $plain);
        $this->assertStringContainsString("Billing address:\nExample & Sons\nDam 2\n", $plain);
        $this->assertStringContainsString("Order notes:\nRing twice & wait\n\nThanks\n\n", $plain);
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('providePayments')]
    public function testWhatIsPaidAndWhatIsNot(
        string $gateway,
        string $status,
        array $fields,
        string $intro,
        string $html,
        string $plain,
        bool $isBold = false
    ): void {
        $order = $this->order($status, $fields, gateway: $gateway);
        $email = $this->send($order);
        $words = $this->words($email['HtmlContent']);

        $this->assertStringContainsString($intro, $words);
        $this->assertStringContainsString($intro, $email['PlainContent']);
        $this->assertStringContainsString("Total\n\$20.00\n" . $html . "\nDetails", $words);
        $this->assertStringContainsString("Total: \$20.00\n" . $plain . "\n\nDETAILS", $email['PlainContent']);
        $this->assertSame($isBold, str_contains($email['HtmlContent'], '<strong>Still to pay</strong>'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function providePayments(): array
    {
        $received = 'Hello Ada, we have received your order.';
        $paid = 'Hello Ada, we have received your order and your payment.';

        return [
            'online' => ['Dummy', 'Captured', self::PAID, $paid, "Paid with Dummy\n\$20.00", 'Paid with Dummy: $20.00'],
            'on invoice, paid later' => [
                'Manual',
                'Authorized',
                self::PAID,
                $paid,
                "Paid Invoice\n\$20.00",
                'Paid (Invoice): $20.00',
            ],
            'on invoice' => [
                'Manual',
                'Authorized',
                [],
                $received,
                "Still to pay Invoice\n\$20.00",
                'Still to pay (Invoice): $20.00',
                true,
            ],
            'before the payment' => ['', '', [], $received, "Still to pay\n\$20.00", 'Still to pay: $20.00', true],
            'for a part' => [
                'Dummy',
                'Captured',
                ['StubPaid' => 5],
                $received,
                "Paid\n\$5.00\nStill to pay\n\$15.00",
                "Paid: \$5.00\nStill to pay: \$15.00",
                true,
            ],
            'reserved' => [
                'Dummy',
                'Authorized',
                [],
                $received,
                "Reserved Dummy\n\$20.00",
                'Reserved (Dummy): $20.00',
            ],
            'being confirmed' => [
                'Dummy',
                'PendingPurchase',
                [],
                $received,
                "Awaiting confirmation Dummy\n\$20.00",
                'Awaiting confirmation (Dummy): $20.00',
            ],
        ];
    }

    public function testAFreeOrderSaysNothingAboutPaying(): void
    {
        $order = $this->order('', self::PAID, [['Title' => 'Sample', 'UnitPrice' => 0]]);
        $this->assertBothSay('Hello Ada, we have received your order.', $order);
        $this->assertMatchesRegularExpression('/Total: \$0\.00\n\nDETAILS/', $this->plain($order));
    }

    public function testTheDetailsOfALine(): void
    {
        $contents = implode(' + ', array_fill(0, 30, 'Praline, dark'));
        $order = $this->order('Captured', self::PAID, [
            ['Title' => 'Board', 'StubEngraving' => 'Opa & "Oma" <3'],
            ['Title' => 'Box', 'StubContents' => $contents, 'Quantity' => 3],
            ['Title' => 'Ribbon', 'UnitPrice' => 4, 'QuantityDecimal' => 2.5, 'Quantity' => 3],
        ]);
        $this->assertBothSay("Engraving: “Opa & \"Oma\" <3”\nLetters: Italic\nQuantity: 1\n", $order);
        $this->assertBothSay($contents . "\nQuantity: 3, \$10.00 each\n", $order);
        $this->assertBothSay("Quantity: 2.5 m, \$4.00 / m\n", $order);
        $this->assertNeitherSays('Contains: milk', $order);

        Config::modify()->set(ShopCurrency::class, 'decimal_delimiter', ',');
        $this->assertBothSay("Quantity: 2,5 m, \$4,00 / m\n", $order);

        Config::modify()->set(EmailPart::class, 'food_information', true);
        $this->assertBothSay("Quantity: 1\nContains: milk\n", $order);
    }

    public function testSizeAndColour(): void
    {
        $variation = Variation::create(['Price' => 10]);
        $variation->write();
        foreach (['Size' => 'M', 'Colour' => 'blue'] as $name => $value) {
            $type = AttributeType::create(['Name' => $name, 'Label' => $name]);
            $type->write();
            $attribute = AttributeValue::create(['Value' => $value, 'TypeID' => $type->ID]);
            $attribute->write();
            $variation->AttributeValues()->add($attribute);
        }
        $order = $this->order('Captured', self::PAID, [
            ['Title' => 'Shirt', 'ClassName' => VariationItem::class, 'ProductVariationID' => $variation->ID],
        ]);

        $this->assertBothSay("Size: M, Colour: blue\nQuantity: 1\n", $order);
    }

    public function testTotalsWithADiscountAndTheNoteAboutVat(): void
    {
        Config::modify()->set(CartPart::class, 'tax_note', 'included');
        $order = $this->order();
        foreach ([['Chargable', 4.95], ['Deductable', 5]] as [$type, $amount]) {
            OrderModifier::create(['OrderID' => $order->ID, 'Type' => $type, 'Amount' => $amount])->write();
        }
        $email = $this->send($order);

        $this->assertMatchesRegularExpression(
            '/Sub-total\n\$20\.00\n[^\n]+\n\$4\.95\n[^\n]+\n\(\$5\.00\)\nTotal VAT included\n\$20\.00\n/',
            $this->words($email['HtmlContent'])
        );
        $this->assertMatchesRegularExpression(
            '/Sub-total: \$20\.00\n[^\n]+: \$4\.95\n[^\n]+: \(\$5\.00\)\n\nTotal \(VAT included\): \$20\.00\n/',
            $email['PlainContent']
        );
    }

    public function testTheLinkWorksWithoutSigningIn(): void
    {
        $member = Member::create(['Email' => 'ada@example.com', 'FirstName' => 'Ada']);
        $member->write();
        foreach ([0, $member->ID] as $memberID) {
            $order = $this->order('Captured', self::PAID + ['MemberID' => $memberID]);
            $email = $this->send($order);
            $this->assertSame(1, preg_match('/View the order: (\S+)/', $email['PlainContent'], $link));
            $this->assertStringStartsWith(Director::absoluteBaseURL(), $link[1]);
            $this->assertStringContainsString('href="' . htmlspecialchars($link[1]) . '"', $email['HtmlContent']);

            ShoppingCart::singleton()->clear(false);
            $this->session()->clearAll();
            SSViewer::set_themes([
                'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
                EmailPart::THEME,
                '$default',
            ]);
            $response = $this->get(Director::makeRelative($link[1]));
            $this->assertSame(200, $response->getStatusCode());
            $this->assertStringContainsString((string) $order->Reference, (string) $response->getBody());
        }
    }

    public function testWithdrawal(): void
    {
        $order = $this->order('Captured', self::PAID + ['StubWithdrawal' => 'open']);
        $link = 'http://localhost/withdraw/1?t=x';
        $email = $this->send($order);
        $this->assertStringContainsString(
            "Returns\nYou can withdraw until 14 days after you receive the order. Withdraw from my purchase\n"
            . "Board <1> can't be withdrawn: Made with your own text\n",
            $this->words($email['HtmlContent'])
        );
        $this->assertStringContainsString('href="' . $link . '"', $email['HtmlContent']);
        $this->assertStringContainsString(
            "RETURNS\nYou can withdraw until 14 days after you receive the order.\n"
            . "Board <1> can't be withdrawn: Made with your own text\nWithdraw from my purchase: $link\n",
            $email['PlainContent']
        );

        $order->StubWithdrawal = 'business';
        $this->assertNeitherSays('withdraw', $order);
        Config::modify()->set(EmailPart::class, 'returns_for_business', true);
        $this->assertBothSay('You can withdraw', $order);
    }

    public function testThePageWithTheTermsWhenItIsPublished(): void
    {
        $page = SiteTree::create(['Title' => 'Terms & conditions', 'URLSegment' => 'terms']);
        $page->write();
        $config = SiteConfig::current_site_config();
        $config->TermsPageID = $page->ID;
        $config->write();
        $order = $this->order('Captured', self::PAID + ['StubWithdrawal' => 'open']);
        $this->assertNeitherSays('Terms', $order);

        $page->publishSingle();
        $email = $this->send($order);
        $link = Director::absoluteBaseURL() . '/terms';
        $this->assertStringContainsString('Returns and terms', $this->words($email['HtmlContent']));
        $this->assertStringContainsString('href="' . $link . '"', $email['HtmlContent']);
        $this->assertStringContainsString('Terms & conditions: ' . $link, $email['PlainContent']);

        $order->StubWithdrawal = '';
        $this->assertStringContainsString("TERMS\nTerms & conditions", $this->plain($order));
    }

    public function testTheShopsOwnText(): void
    {
        $this->shopText('<h3>Opening hours</h3><p>See <a href="/hours">our page</a> &amp; '
            . '<a href="mailto:a@example.com">a@example.com</a>.</p><ul><li>Monday</li><li>Friday</li></ul>');
        $email = $this->send($this->order());
        $link = Director::absoluteBaseURL() . '/hours';

        $this->assertMatchesRegularExpression(
            '#<a href="' . preg_quote($link, '#') . '" style="color:[^"]+" class="silvershop-link">our page</a>#',
            $email['HtmlContent']
        );
        $this->assertStringContainsString(
            "Opening hours\nSee our page ($link) & a@example.com.\n\nMonday\nFriday\n",
            $email['PlainContent']
        );
    }

    public function testWhatACustomerTypesIsTextInBothVersions(): void
    {
        $nasty = '<script>alert("x")</script> &amp; \'b\'';
        $order = $this->order('Captured', [
            'FirstName' => $nasty,
            'Surname' => $nasty,
            'Notes' => $nasty,
            'IsGift' => true,
            'GiftMessage' => $nasty,
            'VATNumber' => '<b>1</b>',
            'ShippingAddressID' => $this->address(['Address' => $nasty])->ID,
            'StubMoment' => '<i>now</i>',
            'StubDownload' => $nasty,
        ] + self::PAID, [['Title' => $nasty, 'StubEngraving' => $nasty, 'StubContents' => $nasty]]);
        $config = SiteConfig::current_site_config();
        $config->update(['ShopName' => $nasty, 'ContactPhone' => $nasty, 'StoreStreet' => $nasty, 'StoreCity' => 'A']);
        $config->write();
        $email = $this->send($order);
        $html = (string) $email['HtmlContent'];

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<i>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('&amp;lt;', $html, 'escaped twice');
        $this->assertGreaterThanOrEqual(11, substr_count($this->words($html), $nasty));
        $plain = (string) $email['PlainContent'];
        $this->assertGreaterThanOrEqual(11, substr_count($plain, $nasty), $plain);
        $this->assertStringNotContainsString('&lt;', $plain);
        $this->assertStringNotContainsString('&#039;', $plain);
        $this->assertStringNotContainsString('&quot;', $plain);
    }

    public function testEveryAddressIsComplete(): void
    {
        $this->shopText('<p><a href="contact">Contact</a><img src="/assets/x.png" alt=""></p>');
        $order = $this->order('Captured', self::PAID + ['StubWithdrawal' => 'open', 'StubDownload' => 'Manual'], [
            ['Title' => 'Mug', 'ImageID' => $this->image()->ID],
        ]);
        $html = $this->html($order);
        preg_match_all('/\s(?:href|src)="([^"]*)"/', $html, $addresses);
        $this->assertGreaterThan(6, count($addresses[1]));
        foreach ($addresses[1] as $address) {
            $this->assertMatchesRegularExpression('#^(https?://|mailto:)#', $address);
        }
        $this->assertDoesNotMatchRegularExpression('#: /#', $this->plain($order));
    }

    public function testTheLanguageIsThatOfTheOrderWhoeverSendsIt(): void
    {
        $titles = [];
        foreach (['en', 'nl', 'de', 'fr', 'it', 'es'] as $language) {
            $file = Yaml::parseFile(dirname(__DIR__, 3) . '/lang/' . $language . '.yml');
            $texts = $file[$language]['SilverShop\Storefront'];
            $order = $this->order('Authorized', [
                'Locale' => $language . '_' . ($language === 'en' ? 'US' : strtoupper($language)),
                'StubPickup' => true,
                'StubWithdrawal' => 'open',
            ], gateway: 'Manual');
            $email = $this->send($order);
            $this->assertSame('en_US', i18n::get_locale(), 'as it was');
            $this->assertStringContainsString('<html lang="' . $language, $email['HtmlContent']);
            foreach (
                ['ConfirmationTitle', 'ConfirmationNumber', 'EmailNext', 'EmailToPay', 'EmailPickup', 'EmailRoute',
                'ConfirmationDetails', 'OrderSummary', 'ConfirmationView', 'EmailReturns', 'EmailQuestions'] as $key
            ) {
                $this->assertStringContainsString($texts[$key], $this->words($email['HtmlContent']), $language);
                $this->assertStringContainsStringIgnoringCase($texts[$key], $email['PlainContent'], $language);
            }
            $titles[] = $texts['ConfirmationTitle'];
            $this->assertStringNotContainsString('{', $this->words($email['HtmlContent']), $language);
        }
        $this->assertCount(6, array_unique($titles));
    }

    public function testFortyLinesStayFarBelowWhatGmailCutsOff(): void
    {
        $image = $this->image('a-photo-with-a-rather-long-name-as-cameras-give-them-20261210-120600.png');
        $line = [
            'Title' => 'A product with a name of about fifty characters, yes',
            'StubContents' => 'Size: M, Colour: blue',
            'StubEngraving' => 'For grandpa, 80 years',
            'ImageID' => $image->ID,
            'Quantity' => 2,
        ];
        $one = $this->html($this->order('Captured', self::PAID, [$line]));
        $this->assertLessThan(30 * 1024, strlen($one));
        $forty = $this->html($this->order('Captured', self::PAID, array_fill(0, 40, $line)));
        $this->assertSame(40, substr_count($forty, 'For grandpa'));
        $this->assertLessThan(80 * 1024, strlen($forty));
    }

    public function testPhotosAreOptional(): void
    {
        $photo = ['Title' => 'Mug', 'ImageID' => $this->image()->ID];
        $html = $this->html($this->order('Captured', self::PAID, [$photo, ['Title' => 'Board']]));
        $this->assertSame(1, preg_match_all('/<img src="[^"]+" width="64" height="64" alt=""/', $html));
        $this->assertSame(2, substr_count($html, 'style="width:80px;padding:14px 0;'), 'lined up');

        $html = $this->html($this->order('Captured', self::PAID, [['Title' => 'Board']]));
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('width:80px;padding:14px 0;', $html);

        $draft = ['Title' => 'Mug', 'ImageID' => $this->image('draft.png', publish: false)->ID];
        $this->assertStringNotContainsString('<img', $this->html($this->order('Captured', self::PAID, [$draft])));
    }

    public function testWhoTheShopIs(): void
    {
        $config = SiteConfig::current_site_config();
        $config->update([
            'ShopName' => 'Mugs & More',
            'LegalName' => 'Example BV',
            'VatNumber' => 'NL1B01',
            'InvoiceRegistrationNumber' => '12345678',
            'ContactEmail' => 'help@example.com',
            'ContactPhone' => '020 123 45 67',
            'StoreStreet' => 'Kerkstraat 1',
            'StorePostcode' => '1017 GA',
            'StoreCity' => 'Amsterdam',
            'StoreCountryCode' => 'NL',
        ]);
        $config->write();
        $order = $this->order();
        $email = $this->send($order);
        $words = $this->words($email['HtmlContent']);

        $this->assertStringStartsWith("Mugs & More\n", $words);
        $this->assertStringContainsString(
            "Questions\nEmail help@example.com or call 020 123 45 67, and mention the order number.\n"
            . "Mugs & More\nExample BV\nKerkstraat 1, ",
            $words
        );
        $this->assertStringContainsString("\nCompany number 12345678, VAT number NL1B01", $words);
        $this->assertStringNotContainsString(', NL', explode('Kerkstraat', $words)[1], 'the country is clear');
        $this->assertStringContainsString(
            'href="mailto:help@example.com?subject=Order%20' . $order->Reference . '"',
            $email['HtmlContent']
        );
        $this->assertStringContainsString(
            "QUESTIONS\nEmail help@example.com or call 020 123 45 67, and mention the order number.\n\n"
            . "--\nMugs & More\n",
            $email['PlainContent']
        );

        $config->update(['ContactEmail' => '', 'ContactPhone' => '']);
        $config->write();
        $this->assertBothSay('Email shop@example.com and mention the order number.', $order);
        Config::modify()->set(Email::class, 'admin_email', ['no-reply@example.com' => 'Shop']);
        $this->assertNeitherSays('Questions', $order);
    }

    public function testTheLogoIsInTheEmailItself(): void
    {
        $config = SiteConfig::current_site_config();
        $config->LogoID = $this->image('logo.png', 1000, 250)->ID;
        $config->write();
        $order = $this->order();
        $email = $this->send($order);
        $this->assertStringContainsString(
            '<img src="cid:silvershop-logo.png" class="silvershop-logo" width="220" alt="The Example Shop"',
            $email['HtmlContent']
        );
        $this->assertCount(1, $email['AttachedFiles']);
        $this->assertSame('image/png', $email['AttachedFiles'][0]['mimetype']);

        Config::modify()->set(EmailPart::class, 'embed_logo', false);
        $email = $this->send($order);
        $this->assertMatchesRegularExpression(
            '#<img src="http[^"]+/logo[^"]*\.png" class="silvershop-logo"#',
            $email['HtmlContent']
        );
        $this->assertSame([], $email['AttachedFiles']);

        $config->LogoID = $this->image('logo.webp', 400, 400)->ID;
        $config->write();
        $this->assertMatchesRegularExpression(
            '#<img src="[^"]+\.png" class="silvershop-logo" width="64"#',
            $this->html($order)
        );
    }

    public function testOneColour(): void
    {
        $order = $this->order();
        $this->assertStringContainsString('bgcolor="#222222"', $this->html($order));

        Config::modify()->set(EmailPart::class, 'colour', '#1f5f4a');
        $html = $this->html($order);
        $this->assertStringContainsString('bgcolor="#1f5f4a"', $html);
        $this->assertStringContainsString('style="color:#1f5f4a;text-decoration:underline;"', $html);
        $this->assertStringNotContainsString('#222222', $html);

        Config::modify()->set(EmailPart::class, 'colour', 'red;}</style><script>');
        $html = $this->html($order);
        $this->assertStringContainsString('bgcolor="#222222"', $html, 'not a colour');
        $this->assertStringNotContainsString('<script', $html);
    }

    private function shopText(string $html): void
    {
        $page = CheckoutPage::get()->first();
        $page->PurchaseComplete = $html;
        $page->write();
        $page->publishSingle();
    }

    private function shipWith(Order $order): void
    {
        $method = ShippingMethod::create(['Name' => 'Post', 'Description' => '1 to 2 working days']);
        $method->write();
        $order->setField('ShippingMethodID', $method->ID);
        $order->write();
    }
}
