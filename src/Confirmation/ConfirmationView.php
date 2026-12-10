<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Confirmation;

use SilverShop\Checkout\OrderProcessor;
use SilverShop\Forms\OrderActionsForm;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverShop\Page\AccountPage;
use SilverShop\StorefrontComponents\Cart\CartFragments;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Convert;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Security;

/**
 * An order on the page after ordering, in words for the customer: what happened, what happens next, the details and the
 * payment. It only says what is known for this order: an email that is really sent, the chosen delivery time, the
 * amount still to pay.
 *
 * Extensions: `updateIsEmailed(bool &$emailed)` for a module that sends its own confirmation, `updateSteps(ArrayList
 * $steps)` and `updateRows(ArrayList $rows)`.
 */
class ConfirmationView extends ModelData
{
    /** Placed, and paid or with the payment arranged (an invoice). */
    public const SUCCESS = 'success';

    /** Placed; the payment is being confirmed. */
    public const PENDING = 'pending';

    public const FAILED = 'failed';

    /** The customer stopped the payment. */
    public const CANCELLED = 'cancelled';

    /** It isn't clear whether the payment came through. */
    public const ERROR = 'error';

    /** Opened the page to pay again, but the order is paid. */
    public const PAID = 'paid';

    /** The order itself was cancelled, by the customer or the shop. */
    public const ORDER_CANCELLED = 'order-cancelled';

    private const UNPAID = [self::FAILED, self::CANCELLED, self::ERROR];

    private Order $order;

    private string $state;

    private Controller $controller;

    private string $reason;

    private Form|false|null $retryForm = null;

    public function __construct(Order $order, string $state, Controller $controller, string $reason = '')
    {
        parent::__construct();
        $this->order = $order;
        $this->controller = $controller;
        $this->reason = $reason;
        $this->state = match (true) {
            in_array((string) $order->Status, ['MemberCancelled', 'AdminCancelled'], true) => self::ORDER_CANCELLED,
            // An old link or the back button says failed, but the order is paid by now.
            in_array($state, self::UNPAID, true) && $order->IsPaid() => self::SUCCESS,
            in_array($state, [self::SUCCESS, self::PENDING, self::PAID, ...self::UNPAID], true) => $state,
            default => self::FAILED,
        };
    }

    public function Order(): Order
    {
        return $this->order;
    }

    public function State(): string
    {
        return $this->state;
    }

    public function IsSuccess(): bool
    {
        return $this->state === self::SUCCESS;
    }

    public function IsPending(): bool
    {
        return $this->state === self::PENDING;
    }

    public function IsAlreadyPaid(): bool
    {
        return $this->state === self::PAID;
    }

    /**
     * The payment didn't come through: the customer can try again.
     */
    public function IsUnpaid(): bool
    {
        return in_array($this->state, self::UNPAID, true);
    }

    /**
     * For the icon and its colour: good, wait, bad or neutral.
     */
    public function Tone(): string
    {
        return match ($this->state) {
            self::SUCCESS, self::PAID => 'good',
            self::PENDING => 'wait',
            self::FAILED, self::ERROR => 'bad',
            default => 'neutral',
        };
    }

    public function Title(): string
    {
        return match ($this->state) {
            self::SUCCESS => _t('SilverShop\\Storefront.ConfirmationTitle', 'Thank you for your order'),
            self::PENDING => _t('SilverShop\\Storefront.ConfirmationPendingTitle', 'Your payment is being processed'),
            self::CANCELLED => _t('SilverShop\\Storefront.ConfirmationCancelledTitle', 'The payment was cancelled'),
            self::ERROR => _t('SilverShop\\Storefront.ConfirmationErrorTitle', 'We could not confirm the payment'),
            self::PAID => _t('SilverShop\\OrderConfirmation.AlreadyPaidHeading', 'This order is already paid'),
            self::ORDER_CANCELLED => rtrim(
                _t('SilverShop\\Storefront.OrderCancelled', 'This order was cancelled.'),
                '.'
            ),
            default => _t('SilverShop\\Storefront.ConfirmationFailedTitle', 'The payment did not go through'),
        };
    }

    public function Intro(): string
    {
        return match ($this->state) {
            self::SUCCESS => _t('SilverShop\\Storefront.ConfirmationIntro', 'We have received your order.'),
            self::PENDING => _t(
                'SilverShop\\Storefront.ConfirmationPendingIntro',
                'Your order has been placed. There is nothing left to do, so you can close this page.'
            ),
            self::ERROR => _t(
                'SilverShop\\Storefront.ConfirmationErrorIntro',
                'Does your bank show the payment as completed? Then please do not pay again, but contact us and '
                . 'mention your order number.'
            ),
            self::PAID => _t(
                'SilverShop\\Storefront.ConfirmationPaidIntro',
                'There is nothing left to do. You will not be charged again.'
            ),
            self::ORDER_CANCELLED => _t(
                'SilverShop\\Storefront.ConfirmationOrderCancelledIntro',
                'Any questions? Contact us and mention your order number.'
            ),
            default => _t(
                'SilverShop\\Storefront.ConfirmationFailedIntro',
                'Nothing has been charged. Your order is saved.'
            ),
        };
    }

    /**
     * Where the confirmation went or will go. Only when the shop really sends one; otherwise to keep the order number.
     */
    public function EmailNote(): string
    {
        $email = trim((string) $this->order->getLatestEmail());
        if ($this->IsSuccess()) {
            return $email !== '' && $this->isEmailed()
                ? _t(
                    'SilverShop\\Storefront.ConfirmationEmailed',
                    'The confirmation has been sent to {email}.',
                    ['email' => $email]
                )
                : _t(
                    'SilverShop\\Storefront.ConfirmationKeepNumber',
                    'Keep the order number in case you have a question.'
                );
        }
        // Core emails a receipt when the payment comes in.
        if ($this->IsPending() && $email !== '' && Order::config()->get('send_receipt')) {
            return _t(
                'SilverShop\\Storefront.ConfirmationPendingEmail',
                'As soon as the payment is confirmed, we will send an email to {email}.',
                ['email' => $email]
            );
        }

        return '';
    }

    /**
     * The payment provider's own words for a payment that failed, when the shop shows those (core's
     * `show_gateway_error_messages`, off by default: some providers answer with raw data).
     */
    public function Reason(): string
    {
        $show = $this->IsUnpaid() && $this->controller->config()->get('show_gateway_error_messages');

        return $show ? trim($this->reason) : '';
    }

    public function Placed(): string
    {
        $placed = (string) $this->order->Placed;
        if ($placed === '') {
            return '';
        }
        /** @var DBDate $date */
        $date = DBField::create_field('Date', substr($placed, 0, 10));

        return (string) $date->Long();
    }

    public function CountLabel(): string
    {
        return CartFragments::singleton()->countLabel($this->order);
    }

    /**
     * What happens next, one sentence (Text) per step: only what is known for this order.
     */
    public function Steps(): ?ArrayList
    {
        if (!$this->IsSuccess() && !$this->IsPending()) {
            return null;
        }
        $steps = ArrayList::create();
        foreach ($this->stepTexts() as $text) {
            $steps->push(ArrayData::create(['Text' => $text]));
        }
        $this->extend('updateSteps', $steps);

        return $steps->count() ? $steps : null;
    }

    /**
     * The order's details: Label and Value (HTML) per row.
     */
    public function Rows(): ?ArrayList
    {
        if (!$this->IsSuccess() && !$this->IsPending()) {
            return null;
        }
        $order = $this->order;
        $details = OrderDetails::singleton();
        $rows = ArrayList::create();
        $shipping = $order->ShippingAddress();
        $billing = $order->BillingAddress();
        // Nothing goes to the address of an order that is picked up.
        $delivered = $shipping->exists() && !$this->isPickup();

        $this->addRow($rows, _t('SilverShop\\Storefront.CheckoutReviewShipping', 'Delivery'), $this->delivery());
        if ($delivered) {
            $this->addRow(
                $rows,
                _t('SilverShop\\Storefront.CheckoutReviewDelivery', 'Delivery address'),
                $details->html($details->address($shipping))
            );
        }
        $this->addRow(
            $rows,
            _t('SilverShop\\OrderConfirmation.Payment', 'Payment'),
            $details->html($this->payment())
        );
        $this->addRow(
            $rows,
            _t('SilverShop\\Storefront.CheckoutReviewContact', 'Contact'),
            $details->html($details->contact($order))
        );
        if ($billing->exists()) {
            $this->addRow(
                $rows,
                _t('SilverShop\\Storefront.CheckoutReviewBilling', 'Billing address'),
                $details->html($delivered && $details->hasSameAddress($order)
                    ? [_t('SilverShop\\Storefront.CheckoutReviewSameAddress', 'Same as the delivery address')]
                    : $details->address($billing))
            );
        }
        $this->addRow(
            $rows,
            _t('SilverShop\\Storefront.CheckoutReviewGift', 'Gift'),
            $details->html($details->gift($order))
        );
        $this->addRow(
            $rows,
            _t('SilverShop\\Storefront.CheckoutSectionNotes', 'Order notes'),
            $details->html(array_filter([trim((string) $order->Notes)]))
        );
        $this->extend('updateRows', $rows);

        return $rows->count() ? $rows : null;
    }

    /**
     * Core's form to pay a placed order or cancel it, with the payment methods as the checkout shows them.
     */
    public function RetryForm(): ?Form
    {
        if (!$this->IsUnpaid()) {
            return null;
        }
        if ($this->retryForm === null) {
            $form = OrderActionsForm::create($this->controller, 'ActionsForm', $this->order);
            if ($this->state === self::ERROR) {
                // It may be paid after all: don't let the customer cancel it here.
                $form->Actions()->removeByName('action_docancel');
            }
            $this->retryForm = $form->Actions()->exists() ? $this->prepare($form) : false;
        }

        return $this->retryForm ?: null;
    }

    /**
     * There is a payment method to try again with (core leaves out the ones that are settled later, like an invoice).
     */
    public function CanRetry(): bool
    {
        return (bool) $this->RetryForm()?->Actions()->fieldByName('action_dopayment');
    }

    /**
     * Without a method to try again with, the page says to contact the shop; when it isn't clear whether the order is
     * paid, the introduction already does.
     */
    public function HasRetry(): bool
    {
        return $this->IsUnpaid() && ($this->state !== self::ERROR || $this->CanRetry());
    }

    /**
     * The orders in the customer's account, when signed in.
     */
    public function OrdersLink(): string
    {
        return Security::getCurrentUser() && AccountPage::get()->exists() ? (string) AccountPage::find_link() : '';
    }

    private function prepare(Form $form): Form
    {
        $fields = $form->Fields();
        $fields->removeByName(['MakePaymentHeader', 'Outstanding']);
        $method = $fields->dataFieldByName('PaymentMethod');
        if ($method instanceof OptionsetField) {
            $method->setTemplate('SilverShop/Storefront/Checkout/OptionCards');
            $method->setFieldHolderTemplate('SilverShop/Storefront/Checkout/OptionCards_holder');
        }
        $form->Actions()->fieldByName('action_dopayment')?->setTitle(_t(
            'SilverShop\\Storefront.ConfirmationPay',
            'Pay {amount}',
            ['amount' => $this->money((float) $this->order->TotalOutstanding(true))]
        ));

        return $form->setTemplate('SilverShop/Storefront/Confirmation/ConfirmationRetryForm');
    }

    private function isEmailed(): bool
    {
        // Core sends a confirmation when the shop turned that on, and a receipt when the order is paid.
        $emailed = (bool) $this->order->ReceiptSent || (bool) OrderProcessor::config()->get('send_confirmation');
        $this->extend('updateIsEmailed', $emailed);

        return $emailed;
    }

    /**
     * @return array<int, string>
     */
    private function stepTexts(): array
    {
        $order = $this->order;
        $status = (string) $order->Status;
        // silvershop-suite/click-and-collect and silvershop-suite/delivery-scheduling keep when the shop did this.
        $is = static fn (string $method): bool => $order->hasMethod($method) && (bool) $order->$method();
        if ($status === 'Complete' || $is('IsCollected')) {
            return [];
        }
        if ($this->isPickup()) {
            if ($is('IsReadyForPickup')) {
                return [_t('SilverShop\\Storefront.ConfirmationStepReady', 'Your order is ready to be picked up.')];
            }
        } elseif ($status === 'Sent' || $order->Dispatched || $is('IsOutForDelivery')) {
            return [_t('SilverShop\\Storefront.ConfirmationStepSent', 'Your order is on its way.')];
        }

        $prepare = $this->IsPending()
            ? _t(
                'SilverShop\\Storefront.ConfirmationStepPreparePending',
                'As soon as the payment is confirmed, we prepare your order.'
            )
            : _t('SilverShop\\Storefront.ConfirmationStepPrepare', 'We prepare your order.');

        return array_values(array_filter([$prepare, $this->handOver()]));
    }

    /**
     * How and when the customer gets the order, as far as that is known.
     */
    private function handOver(): string
    {
        $order = $this->order;
        $moment = str_replace(' · ', ', ', OrderDetails::singleton()->moment($order));
        $asap = $order->hasMethod('IsAsapDelivery') && $order->IsAsapDelivery();
        if ($this->isPickup()) {
            return $moment !== '' && !$asap
                ? _t(
                    'SilverShop\\Storefront.ConfirmationStepPickupMoment',
                    'You can pick it up on {moment}.',
                    ['moment' => $moment]
                )
                // What click-and-collect does when the shop marks the order as ready.
                : _t(
                    'SilverShop\\Storefront.ConfirmationStepPickup',
                    'We send an email when it is ready to be picked up.'
                );
        }
        if ($asap) {
            return _t('SilverShop\\Storefront.ConfirmationStepDeliverSoon', 'We deliver it as soon as possible.');
        }
        if ($moment !== '') {
            return _t(
                'SilverShop\\Storefront.ConfirmationStepDeliverMoment',
                'We deliver it on {moment}.',
                ['moment' => $moment]
            );
        }

        return $this->shippingMethod()
            ? _t('SilverShop\\Storefront.ConfirmationStepSend', 'We send it to the delivery address.')
            : '';
    }

    /**
     * The shipping method with the chosen date and time, or else the shop's own description ("1 to 2 working days"),
     * and where to pick the order up.
     */
    private function delivery(): DBHTMLText
    {
        $details = OrderDetails::singleton();
        $method = $this->shippingMethod();
        $lines = $method ? [(string) $method->Name] : [];
        $moment = $details->moment($this->order);
        $lines[] = $moment !== '' ? $moment : trim((string) $method?->Description);
        $html = $details->html(array_values(array_filter($lines)));

        // The store's name and address, as HTML (silvershop-suite/click-and-collect).
        $store = $this->isPickup() && $this->order->hasMethod('PickupLocationSummary')
            ? trim((string) $this->order->PickupLocationSummary())
            : '';
        if ($store !== '') {
            $html->setValue($html->getValue() . '<br>' . $store);
        }

        return $html;
    }

    /**
     * The payment in words: how, and what is paid or still to pay.
     *
     * @return array<int, string>
     */
    private function payment(): array
    {
        $order = $this->order;
        /** @var Payment|null $payment */
        $payment = $order->Payments()
            ->exclude('Status', ['Created', 'Void'])
            ->sort(['Created' => 'DESC', 'ID' => 'DESC'])
            ->first();
        $method = $payment ? (string) GatewayInfo::niceTitle($payment->Gateway) : '';
        $paid = (float) $order->TotalPaid();
        $open = (float) $order->TotalOutstanding(false);

        $state = match (true) {
            $this->IsPending() => _t('SilverShop\\Storefront.AwaitingConfirmation', 'Awaiting confirmation'),
            $payment?->Status === 'Refunded' && $paid <= 0
                => _t('SilverShop\\Storefront.ConfirmationRefunded', 'Refunded'),
            (float) $order->GrandTotal() <= 0 => _t('SilverShop\\Storefront.Free', 'Free'),
            $order->IsPaid() || $open <= 0 => _t('SilverShop\\Storefront.StepPaid', 'Paid'),
            // Reserved on the customer's card, and charged later.
            $payment?->Status === 'Authorized' && !GatewayInfo::isManual($payment->Gateway) => _t(
                'SilverShop\\Storefront.ConfirmationReserved',
                '{amount} reserved',
                ['amount' => $this->money($open)]
            ),
            default => _t(
                'SilverShop\\Storefront.ConfirmationToPay',
                'Still to pay: {amount}',
                ['amount' => $this->money($open)]
            ),
        };

        return array_values(array_filter([$method, $state]));
    }

    private function isPickup(): bool
    {
        return $this->order->hasMethod('IsPickup') && (bool) $this->order->IsPickup();
    }

    private function shippingMethod(): ?ModelData
    {
        $method = $this->order->hasMethod('ShippingMethod') ? $this->order->ShippingMethod() : null;

        return $method && $method->exists() ? $method : null;
    }

    private function addRow(ArrayList $rows, string $label, DBHTMLText $value): void
    {
        if (trim((string) $value->getValue()) !== '') {
            $rows->push(ArrayData::create(['Label' => $label, 'Value' => $value]));
        }
    }

    private function money(float $amount): string
    {
        /** @var ShopCurrency $money */
        $money = DBField::create_field(ShopCurrency::class, $amount);

        // plain text: it goes into a sentence
        return html_entity_decode(strip_tags($money->Nice()));
    }
}
