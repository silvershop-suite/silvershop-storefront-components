<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Checkout\OrderProcessor;
use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Confirmation\ConfirmationPart;
use SilverShop\StorefrontComponents\Email\EmailPart;
use SilverShop\StorefrontComponents\Tests\Email\Stub\ConfirmationModuleStub;
use SilverShop\StorefrontComponents\Tests\Email\Stub\EmailOrderStub;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Core\Config\Config;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\SSViewer;

/**
 * With silvershop-suite/order-confirmation 1.3, which decides when the confirmation is sent: the page says what became
 * of it, the short email has the same look, and no other module repeats what is in it.
 */
class EmailMomentTest extends EmailTestCase
{
    protected static $required_extensions = [
        Order::class => [ConfirmationModuleStub::class, EmailOrderStub::class],
    ];

    private const SENT = 'The confirmation has been sent to ada@example.com.';

    private const SENDING = 'We are sending the confirmation to ada@example.com.';

    private const LATER = 'As soon as the payment is confirmed, we will send an email to ada@example.com.';

    private const NOTHING = 'Keep the order number in case you have a question.';

    private const UNPAID = ['Status' => 'Unpaid', 'ReceiptSent' => null];

    protected function setUp(): void
    {
        parent::setUp();
        ConfirmationModuleStub::$state = 'none';
        ConfirmationModuleStub::$isOn = true;
        ConfirmationModuleStub::$text = '';
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function provideStates(): array
    {
        return [
            'sent' => ['Authorized', 'sent', self::SENT],
            'being sent' => ['Authorized', 'sending', self::SENDING],
            'could not be sent' => ['Authorized', 'none', self::NOTHING],
            'pending, an email follows' => ['PendingPurchase', 'later', self::LATER],
            'pending, without an email' => ['PendingPurchase', 'none', ''],
            'failed' => ['Void', 'none', ''],
        ];
    }

    #[DataProvider('provideStates')]
    public function testThePageSaysWhatBecameOfTheEmail(string $payment, string $state, string $expected): void
    {
        $this->useConfirmationPage();
        ConfirmationModuleStub::$state = $state;
        // These are no longer asked.
        Config::modify()->set(OrderProcessor::class, 'send_confirmation', $state === 'none');
        Config::modify()->set(Order::class, 'send_receipt', $state === 'none');
        $page = $this->words((string) $this->get($this->order($payment, self::UNPAID)->ConfirmationLink())->getBody());

        foreach ([self::SENT, self::SENDING, self::LATER, self::NOTHING] as $sentence) {
            $sentence === $expected
                ? $this->assertStringContainsString($sentence, $page)
                : $this->assertStringNotContainsString($sentence, $page);
        }
    }

    public function testHowToPayIsTheFirstStep(): void
    {
        ConfirmationModuleStub::$text = 'Transfer $20.00 to <NL00> within 14 days.';
        $order = $this->order('Authorized', self::UNPAID, gateway: 'Manual');

        $this->assertBothSay(ConfirmationModuleStub::$text, $order);
        $this->assertStringContainsString(
            "1. Transfer \$20.00 to <NL00> within 14 days.\n2. We prepare your order.",
            $this->plain($order)
        );

        $this->useConfirmationPage();
        $this->assertMatchesRegularExpression(
            '#steps__item"><span>Transfer \$20\.00 to &lt;NL00&gt; within 14 days\.</span>#',
            (string) $this->get($order->ConfirmationLink())->getBody()
        );
    }

    public function testPaymentReceivedIsShort(): void
    {
        $order = $this->order('Captured', self::PAID + ['StubDownload' => 'Manual (pdf)']);
        $html = $this->words((string) $this->render($order, 'PaymentReceivedEmail')->RAW());
        $plain = (string) $this->render($order, 'PaymentReceivedEmailPlain')->Plain();

        foreach ([$html, $plain] as $email) {
            $this->assertStringContainsString('We have received the payment', $email);
            $this->assertStringContainsString('Thank you. The order of $20.00 is paid.', $email);
            $this->assertStringContainsString((string) $order->Reference, $email);
            $this->assertStringContainsString('View the order', $email);
            $this->assertStringContainsString('Manual (pdf)', $email, 'the files are there once they are paid');
            $this->assertStringContainsString('Email shop@example.com and mention the order number.', $email);
            foreach (['Mug', 'Order summary', 'What happens next', 'Contact', 'Damrak'] as $rest) {
                $this->assertStringNotContainsStringIgnoringCase($rest, $email, 'not the whole confirmation again');
            }
        }
    }

    public function testPaymentReceivedIsInTheLanguageOfTheOrder(): void
    {
        $titles = [
            'nl_NL' => 'De betaling is ontvangen',
            'de_DE' => 'Die Zahlung ist eingegangen',
            'fr_FR' => 'Nous avons bien reçu le paiement',
            'it_IT' => 'Abbiamo ricevuto il pagamento',
            'es_ES' => 'Hemos recibido el pago',
        ];
        $order = $this->order();
        foreach ($titles as $locale => $title) {
            $order->Locale = $locale;
            $plain = (string) $this->render($order, 'PaymentReceivedEmailPlain')->Plain();
            $this->assertStringStartsWith($title, $plain);
            $this->assertStringNotContainsString('paid', $plain);
        }
    }

    /**
     * silvershop-suite/delivery-scheduling asks this before it sends "your order is scheduled".
     */
    public function testTheChosenTimeIsInTheConfirmation(): void
    {
        $order = $this->order();
        $this->assertTrue($this->isScheduleShown($order));

        ConfirmationModuleStub::$isOn = false;
        $this->assertFalse($this->isScheduleShown($order), 'core decides when, and not every order gets one');
        ConfirmationModuleStub::$isOn = true;

        Config::modify()->set(SSViewer::class, 'themes', ['$public', '$default']);
        SSViewer::set_themes(['$public', '$default']);
        $this->assertFalse($this->isScheduleShown($order), "core's own email doesn't have it");

        Config::modify()->set(EmailPart::class, 'enabled', true);
        $this->assertTrue($this->isScheduleShown($order), "a theme with the part's email templates of its own");
        Config::modify()->set(EmailPart::class, 'enabled', null);

        Config::modify()->set(SSViewer::class, 'themes', ['$public', EmailPart::THEME, '$default']);
        SSViewer::set_themes(LeftAndMain::config()->uninherited('admin_themes'));
        $this->assertTrue($this->isScheduleShown($order), 'somebody in the CMS is the cause');
    }

    private function isScheduleShown(Order $order): bool
    {
        $isShown = false;
        $order->extend('updateConfirmationShowsSchedule', $isShown);

        return $isShown;
    }

    private function render(Order $order, string $template): mixed
    {
        return ArrayData::create(['Order' => $order])->renderWith('SilverShop/OrderConfirmation/Email/' . $template);
    }

    private function useConfirmationPage(): void
    {
        SSViewer::set_themes([
            '$public',
            ConfirmationPart::THEME,
            EmailPart::THEME,
            'silvershop-suite/storefront-components:/tests/php/Checkout/theme',
            '$default',
        ]);
    }
}
