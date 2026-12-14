<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverShop\StorefrontComponents\Order\OrderLineText;
use SilverShop\StorefrontComponents\Order\OrderPayment;
use SilverShop\StorefrontComponents\Order\OrderRow;
use SilverShop\StorefrontComponents\Order\OrderView;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Core\Convert;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * The confirmation email of an order. The HTML and the plain text are made from this one set of data; what happens
 * next and the details are those of the thank-you page ({@see OrderView}). Texts are safe HTML without any styling, so
 * both versions can use them: core makes plain text of the second one.
 *
 * There is a short version for when the money arrives later ({@see self::forPayment()}): the order number, the amount
 * and the button. It is the same email with less in it.
 *
 * Extensions, besides `updateSteps` and `updateRows`: `updateLineDetails(array &$details, OrderItem $item)` for lines
 * of text under a product, and `updateLink(string &$link)` for the order's page.
 */
class OrderEmail extends OrderView
{
    private const HTML = 'SilverShop/Storefront/Email/OrderEmail';

    private const PLAIN = 'SilverShop/Storefront/Email/OrderEmailPlain';

    private static array $casting = [
        'PlainText' => 'HTMLFragment',
    ];

    private ?EmailShop $shop = null;

    private ?ArrayList $lines = null;

    private bool $isShort = false;

    /**
     * Make it the short email that says the payment was received, after a confirmation with something still to pay.
     */
    public function forPayment(): static
    {
        $this->isShort = true;

        return $this;
    }

    public function IsShort(): bool
    {
        return $this->isShort;
    }

    /**
     * The email as HTML.
     */
    public function forTemplate(): string
    {
        return trim($this->render(self::HTML));
    }

    /**
     * The same email without markup. Values are escaped once: Silverstripe decodes them when it makes the plain text.
     */
    public function PlainText(): string
    {
        $text = (string) preg_replace_callback(
            '#<h2>(.*?)</h2>\s*#su',
            static fn (array $title): string => Convert::raw2xml(mb_strtoupper(html_entity_decode($title[1]))) . "\n",
            $this->render(self::PLAIN)
        );

        return trim((string) preg_replace('/^[^\S\n]+|[^\S\n]+$/mu', '', $text));
    }

    public function Language(): string
    {
        return i18n::convert_rfc1766(i18n::get_locale());
    }

    public function Shop(): EmailShop
    {
        return $this->shop ??= EmailShop::create($this->order);
    }

    public function IsPending(): bool
    {
        return !$this->order->IsPaid() && $this->order->hasMethod('HasPendingPayments')
            && $this->order->HasPendingPayments();
    }

    // ---- what happened ----------------------------------------------------------------------------------------------

    public function DocumentTitle(): string
    {
        if ($this->isShort) {
            return _t(
                'SilverShop\\Storefront.EmailPaymentDocument',
                'Payment received for order {number}',
                ['number' => (string) $this->order->Reference]
            );
        }

        return _t(
            'SilverShop\\Storefront.EmailTitle',
            'Confirmation of order {number}',
            ['number' => (string) $this->order->Reference]
        );
    }

    /**
     * What a mail program shows after the subject: the payment, and when the order comes.
     */
    public function Preview(): string
    {
        if ($this->isShort) {
            return $this->Intro();
        }
        $payment = $this->payment();
        $state = $payment->state === OrderPayment::PAID ? $this->paidLabel($payment) : $this->paymentState($payment);
        $steps = $this->stepTexts();

        return EmailText::singleton()->clean(implode(' ', array_filter([
            $payment->state === OrderPayment::FREE ? '' : $state . '.',
            $steps['hand-over'] ?? '',
        ])));
    }

    public function Title(): string
    {
        return $this->isShort
            ? _t('SilverShop\\Storefront.EmailPaymentTitle', 'We have received the payment')
            : _t('SilverShop\\Storefront.ConfirmationTitle', 'Thank you for your order');
    }

    public function Intro(): string
    {
        if ($this->isShort) {
            return _t(
                'SilverShop\\Storefront.EmailPaymentIntro',
                'Thank you. The order of {amount} is paid.',
                ['amount' => $this->Total()]
            );
        }
        $isPaid = $this->payment()->state === OrderPayment::PAID;
        $member = $this->order->Member();
        $name = trim((string) ($this->order->FirstName ?: ($member->exists() ? $member->FirstName : '')));
        if ($name === '') {
            return $isPaid
                ? _t('SilverShop\\Storefront.EmailIntroPaid', 'We have received your order and your payment.')
                : _t('SilverShop\\Storefront.ConfirmationIntro', 'We have received your order.');
        }

        return $isPaid
            ? _t(
                'SilverShop\\Storefront.EmailHelloPaid',
                'Hello {name}, we have received your order and your payment.',
                ['name' => $name]
            )
            : _t('SilverShop\\Storefront.EmailHello', 'Hello {name}, we have received your order.', ['name' => $name]);
    }

    public function Steps(): ?ArrayList
    {
        $steps = parent::Steps();
        foreach ($steps ?? [] as $step) {
            $step->Text = EmailText::singleton()->line(OrderRow::text($step));
        }

        return $steps;
    }

    /**
     * The files that were bought, once they are paid (silvershop-suite/downloads): Title and Link.
     */
    public function Downloads(): ?ArrayList
    {
        $order = $this->order;
        $list = ArrayList::create();
        foreach ($order->hasMethod('DownloadLinksForOrder') ? $order->DownloadLinksForOrder() : [] as $download) {
            $list->push(ArrayData::create([
                'Title' => (string) $download->Title,
                'Link' => $this->absolute((string) $download->Link),
            ]));
        }

        return $list->count() ? $list : null;
    }

    /**
     * The order's page, for who has the email. A guest without an account can only open it with the key that
     * silvershop-suite/order-confirmation gives an order; without that module there is no page to link to.
     */
    public function OrderLink(): string
    {
        $order = $this->order;
        $link = '';
        // Not Order::Link(): that needs an account page as soon as somebody is signed in.
        if ($order->hasMethod('ConfirmationLink') && $order->GuestToken && CheckoutPage::get()->exists()) {
            $link = (string) $order->ConfirmationLink();
        } elseif ($order->MemberID && AccountPage::get()->exists()) {
            $link = Controller::join_links(AccountPage::find_link(), 'order', $order->ID);
        }
        $this->extend('updateLink', $link);

        return $this->absolute($link);
    }

    // ---- the order --------------------------------------------------------------------------------------------------

    /**
     * Title, Details (a list of Text), Total and Image (an address, or empty) per product.
     */
    public function Lines(): ArrayList
    {
        return $this->lines ??= ArrayList::create($this->lineList());
    }

    /**
     * Without any photo the lines take the whole width.
     */
    public function HasPhotos(): bool
    {
        foreach ($this->Lines() as $line) {
            if ($line->Image !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Sub-total, shipping, discount, tax: Label and Amount.
     */
    public function Totals(): ArrayList
    {
        $totals = ArrayList::create([
            $this->amount(
                _t('SilverShop\\Model\\Order.SubTotal', 'Sub-total'),
                $this->money((float) $this->order->SubTotal())
            ),
        ]);
        foreach ($this->order->Modifiers() as $modifier) {
            if ($modifier->ShowInTable()) {
                $value = $modifier->TableValue();
                $totals->push($this->amount(
                    OrderRow::text($modifier->obj('TableTitle')),
                    $this->money((float) ($value instanceof DBField ? $value->getValue() : $value))
                ));
            }
        }

        return $totals;
    }

    public function Total(): string
    {
        return $this->money($this->payment()->total);
    }

    /**
     * "VAT included", as under the total in the cart.
     */
    public function TaxNote(): string
    {
        return match ((string) CartPart::config()->get('tax_note')) {
            'included' => _t('SilverShop\\Storefront.VatIncluded', 'VAT included'),
            'excluded' => _t('SilverShop\\Storefront.VatExcluded', 'VAT excluded'),
            default => '',
        };
    }

    /**
     * What is paid or still to pay: Label, Note (the method), Amount and IsOpen, for what the customer still has to do.
     */
    public function PaymentAmounts(): ArrayList
    {
        $payment = $this->payment();
        $list = ArrayList::create();
        $paid = $this->paidLabel($payment);
        // The method is already in "Paid with iDEAL".
        $note = $payment->method;
        $paidNote = $payment->isManual ? $note : '';
        switch ($payment->state) {
            case OrderPayment::FREE:
                break;
            case OrderPayment::PAID:
                $list->push($this->amount($paid, $this->money($payment->paid ?: $payment->total), $paidNote));
                break;
            case OrderPayment::OPEN:
                if ($payment->paid > 0) {
                    $list->push($this->amount(
                        _t('SilverShop\\Storefront.StepPaid', 'Paid'),
                        $this->money($payment->paid)
                    ));
                }
                $list->push($this->amount(
                    _t('SilverShop\\Storefront.EmailToPay', 'Still to pay'),
                    $this->money($payment->open),
                    $payment->isManual ? $note : '',
                    true
                ));
                break;
            case OrderPayment::RESERVED:
                $list->push($this->amount(
                    _t('SilverShop\\Storefront.EmailReserved', 'Reserved'),
                    $this->money($payment->open),
                    $note
                ));
                break;
            default:
                $list->push($this->amount($this->paymentState($payment), $this->money($payment->total), $note));
        }

        return $list;
    }

    // ---- details ----------------------------------------------------------------------------------------------------

    /**
     * As on the page, with Texts: the lines as safe HTML.
     */
    public function Rows(): ?ArrayList
    {
        $rows = parent::Rows();
        foreach ($rows ?? [] as $row) {
            $row->Texts = ArrayList::create(array_map(
                fn (string $line): ArrayData => ArrayData::create(['Text' => EmailText::singleton()->line($line)]),
                $row->textLines()
            ));
            $row->Link = $this->absolute((string) $row->Link);
        }

        return $rows;
    }

    /**
     * The shop's own text of the checkout page (PurchaseComplete), with the email's styles on its elements.
     */
    public function ShopText(): ?DBHTMLText
    {
        return EmailText::singleton()->html($this->purchaseComplete());
    }

    /**
     * The same with the address after each link.
     */
    public function PlainShopText(): ?DBHTMLText
    {
        return EmailText::singleton()->plain($this->purchaseComplete());
    }

    /**
     * The right of withdrawal in plain sentences with a link that works without signing in
     * (silvershop-suite/withdrawal): First (the sentence before the link), Others, Link and LinkTitle.
     */
    public function Returns(): ?ArrayData
    {
        $info = $this->withdrawal();
        $isBusiness = (string) $info?->State === 'business';
        if (!$info || ($isBusiness && !EmailPart::config()->get('returns_for_business'))) {
            return null;
        }
        $lines = [];
        foreach ($info->Lines as $line) {
            $lines[] = ArrayData::create(['Text' => EmailText::singleton()->line(OrderRow::text($line))]);
        }

        return ArrayData::create([
            'First' => array_shift($lines)?->Text,
            'Others' => ArrayList::create($lines),
            'Link' => $this->absolute((string) $info->Link),
            'LinkTitle' => (string) $info->LinkTitle,
        ]);
    }

    public function ReturnsTitle(): string
    {
        return match (true) {
            !$this->Returns() => _t('SilverShop\\Storefront.EmailTerms', 'Terms'),
            !$this->Shop()->Terms() => _t('SilverShop\\Storefront.EmailReturns', 'Returns'),
            default => _t('SilverShop\\Storefront.EmailReturnsTerms', 'Returns and terms'),
        };
    }

    // ---- data an email needs besides that of the page ---------------------------------------------------------------

    protected function rowList(): array
    {
        $rows = parent::rowList();
        // The payment is under the total.
        unset($rows['payment']);
        $rows['gift']->Sort = 30;

        return $rows;
    }

    /**
     * For a pick-up: when and where, with the route. The method is in the order box.
     */
    protected function deliveryRow(): OrderRow
    {
        $details = OrderDetails::singleton();
        $order = $this->order;
        $method = $details->shippingMethod($order);
        $moment = str_replace(' · ', ', ', $details->moment($order));
        if ($this->isDigital()) {
            return OrderRow::make('delivery', '', 10, []);
        }
        if (!$this->isPickup()) {
            return OrderRow::make('delivery', _t('SilverShop\\Storefront.CheckoutReviewShipping', 'Delivery'), 10, [
                (string) $method?->Name,
                $moment !== '' ? $moment : trim((string) $method?->Description),
                // a carrier's parcel point to collect from (shipping-myparcel)
                DBHTMLText::create()->setValue($details->parcelPoint($order))->Plain(),
            ]);
        }
        $store = DBHTMLText::create()->setValue($details->pickupStore($order))->Plain();
        $row = OrderRow::make('delivery', _t('SilverShop\\Storefront.EmailPickup', 'Pick-up'), 10, [
            $moment,
            $store !== '' ? $store : (string) $method?->Name,
        ]);
        $location = $order->hasMethod('PickupStoreLocation') ? $order->PickupStoreLocation() : null;
        if ($location && $location->hasMethod('DirectionsLink')) {
            $row->Link = (string) $location->DirectionsLink();
            $row->LinkTitle = _t('SilverShop\\Storefront.EmailRoute', 'Directions');
        }

        return $row;
    }

    protected function deliveryAddress(): array
    {
        return $this->isDigital() ? [] : parent::deliveryAddress();
    }

    protected function stepTexts(): array
    {
        // Nothing to prepare or send: the files are in the email, or come when they are paid.
        return $this->isDigital() ? [] : parent::stepTexts();
    }

    /**
     * Only files to download (silvershop-suite/downloads).
     */
    protected function isDigital(): bool
    {
        $items = $this->order->Items();
        foreach ($items as $item) {
            $product = $item->hasMethod('Product') ? $item->Product() : null;
            if (!$product || !$product->hasMethod('isDigital') || !$product->isDigital()) {
                return false;
            }
        }

        return $items->exists();
    }

    protected function purchaseComplete(): string
    {
        return (string) CheckoutPage::get()->first()?->dbObject('PurchaseComplete')->forTemplate();
    }

    protected function withdrawal(): ?ModelData
    {
        return $this->order->hasMethod('WithdrawalInfo') ? $this->order->WithdrawalInfo() : null;
    }

    /**
     * @return array<int, ArrayData>
     */
    protected function lineList(): array
    {
        $lines = [];
        foreach ($this->order->Items() as $item) {
            if ($item->ShowInTable()) {
                $lines[] = $this->line(
                    OrderRow::text($item->obj('TableTitle')),
                    $this->lineDetails($item),
                    $this->money((float) $item->Total()),
                    $this->photo($item->Image())
                );
            }
        }

        return $lines;
    }

    /**
     * @param array<int, string> $details
     */
    protected function line(string $title, array $details, string $total, string $image): ArrayData
    {
        return ArrayData::create([
            'Title' => $title,
            'Details' => ArrayList::create(array_map(
                fn (string $detail): ArrayData => ArrayData::create(['Text' => EmailText::singleton()->line($detail)]),
                $details
            )),
            'Total' => $total,
            'Image' => $image,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function lineDetails(OrderItem $item): array
    {
        $text = OrderLineText::singleton();
        $details = $text->details($item);
        if (EmailPart::config()->get('food_information')) {
            $details = [...$details, ...$text->food($item)];
        }
        $this->extend('updateLineDetails', $details, $item);

        return $details;
    }

    protected function photo(mixed $image): string
    {
        $photo = EmailImages::singleton()->square($image, 64);

        return $photo ? $this->absolute((string) $photo->getURL(false)) : '';
    }

    private function paidLabel(OrderPayment $payment): string
    {
        return $payment->method !== '' && !$payment->isManual
            ? _t('SilverShop\\Storefront.EmailPaidWith', 'Paid with {method}', ['method' => $payment->method])
            : _t('SilverShop\\Storefront.StepPaid', 'Paid');
    }

    protected function amount(string $label, string $amount, string $note = '', bool $isOpen = false): ArrayData
    {
        return ArrayData::create(['Label' => $label, 'Amount' => $amount, 'Note' => $note, 'IsOpen' => $isOpen]);
    }

    protected function money(float $amount): string
    {
        return OrderDetails::singleton()->money($amount);
    }

    private function absolute(string $link): string
    {
        return $link === '' ? '' : (string) Director::absoluteURL($link);
    }

    /**
     * In the language the customer ordered in, whoever sends it.
     */
    private function render(string $template): string
    {
        // A template keeps this object with the order, and the order can be paid between two emails.
        $this->objCacheClear();
        $this->shop = null;
        $this->lines = null;
        $render = fn (): string => (string) $this->renderWith($template)->RAW();
        $locale = (string) $this->order->Locale;
        if ($locale === '' || $locale === i18n::get_locale()) {
            return $render();
        }
        $fluent = 'TractorCow\\Fluent\\State\\FluentState';
        if (class_exists($fluent)) {
            return $fluent::singleton()->withState(static function ($state) use ($locale, $render): string {
                $state->setLocale($locale);

                return i18n::with_locale($locale, $render);
            });
        }

        return i18n::with_locale($locale, $render);
    }
}
