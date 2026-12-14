<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Confirmation;

use SilverShop\Checkout\OrderProcessor;
use SilverShop\Forms\OrderActionsForm;
use SilverShop\Model\Order;
use SilverShop\Page\AccountPage;
use SilverShop\StorefrontComponents\Form\FormErrors;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverShop\StorefrontComponents\Order\OrderStatus;
use SilverShop\StorefrontComponents\Order\OrderView;
use SilverStripe\Control\Controller;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Security;

/**
 * An order on the page after ordering, in words for the customer: what happened and, shared with the confirmation
 * email through {@see OrderView}, what happens next, the details and the payment. It only says what is known for this
 * order: an email that is really sent, the chosen delivery time, the amount still to pay.
 *
 * Extensions: `updateIsEmailed(bool &$emailed)` for a module that sends its own confirmation, and those of OrderView:
 * `updateSteps(ArrayList $steps)` and `updateRows(ArrayList $rows)`.
 */
class ConfirmationView extends OrderView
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

    /** The customer has the confirmation email. These are the values of ConfirmationEmailState(), see emailState(). */
    private const EMAIL_SENT = 'sent';

    /** Another process is sending it right now: the payment provider's message came in together with the customer. */
    private const EMAIL_SENDING = 'sending';

    /** It follows when the payment is confirmed. */
    private const EMAIL_LATER = 'later';

    private const UNPAID = [self::FAILED, self::CANCELLED, self::ERROR];

    private string $state;

    private Controller $controller;

    private string $reason;

    private Form|false|null $retryForm = null;

    public function __construct(Order $order, string $state, Controller $controller, string $reason = '')
    {
        parent::__construct($order);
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
            // From the day after ordering it is the order's own page: a guest comes back to it with the link.
            self::SUCCESS => $this->isLaterVisit()
                ? _t('SilverShop\\Storefront.OrderTitleState', 'Order {number}: {state}', [
                    'number' => (string) $this->order->Reference,
                    'state' => OrderStatus::singleton()->text($this->order),
                ])
                : _t('SilverShop\\Storefront.ConfirmationTitle', 'Thank you for your order'),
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
        $email = ['email' => trim((string) $this->order->getLatestEmail())];
        $state = $this->emailState();
        if ($this->IsSuccess()) {
            return match ($state) {
                self::EMAIL_SENT => _t(
                    'SilverShop\\Storefront.ConfirmationEmailed',
                    'The confirmation has been sent to {email}.',
                    $email
                ),
                self::EMAIL_SENDING => _t(
                    'SilverShop\\Storefront.ConfirmationSending',
                    'We are sending the confirmation to {email}.',
                    $email
                ),
                default => _t(
                    'SilverShop\\Storefront.ConfirmationKeepNumber',
                    'Keep the order number in case you have a question.'
                ),
            };
        }

        return $this->IsPending() && $state === self::EMAIL_LATER
            ? _t(
                'SilverShop\\Storefront.ConfirmationPendingEmail',
                'As soon as the payment is confirmed, we will send an email to {email}.',
                $email
            )
            : '';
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

    public function Steps(): ?ArrayList
    {
        return $this->IsSuccess() || $this->IsPending() ? parent::Steps() : null;
    }

    public function Rows(): ?ArrayList
    {
        return $this->IsSuccess() || $this->IsPending() ? parent::Rows() : null;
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

    /**
     * Ways to pay that the shop has but this form leaves out: core only takes a new payment online here, not one that
     * is settled later (an invoice, a bank transfer). Empty when there is nothing to pay again with online.
     */
    public function OtherWaysToPay(): string
    {
        if (!$this->CanRetry()) {
            return '';
        }
        $titles = [];
        foreach (array_keys(GatewayInfo::getSupportedGateways()) as $gateway) {
            if (GatewayInfo::isManual((string) $gateway)) {
                $titles[] = GatewayInfo::niceTitle((string) $gateway);
            }
        }

        return $titles === [] ? '' : _t(
            'SilverShop\\Storefront.ConfirmationOtherWays',
            'Would you rather pay by {methods}? Contact us and mention the order number.',
            ['methods' => implode(', ', array_unique($titles))]
        );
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
        // Sent back after paying again didn't work: core's message is the provider's own words ("Failure"), or none.
        if (trim(strip_tags((string) $form->getMessage())) !== '' && $form->getMessageType() !== 'good') {
            $form->setMessage(_t(
                'SilverShop\\Storefront.ConfirmationRetryFailed',
                'Paying again did not work. Please check the details or choose another payment method.'
            ), 'bad');
        }
        FormErrors::showAtFields($form);

        return $form->setTemplate('SilverShop/Storefront/Confirmation/ConfirmationRetryForm');
    }

    /**
     * Opened on a later day than the order was placed.
     */
    private function isLaterVisit(): bool
    {
        $placed = substr((string) $this->order->Placed, 0, 10);

        return $placed !== '' && $placed < substr((string) DBDatetime::now()->getValue(), 0, 10);
    }

    /**
     * What became of the confirmation email. silvershop-suite/order-confirmation keeps that since 1.3; before that it
     * follows from core's settings.
     */
    private function emailState(): string
    {
        $order = $this->order;
        if (trim((string) $order->getLatestEmail()) === '') {
            return '';
        }
        $state = match (true) {
            $order->hasMethod('ConfirmationEmailState') => (string) $order->ConfirmationEmailState(),
            // Core sends a confirmation when the shop turned that on, and a receipt when the order is paid.
            $this->IsPending() => Order::config()->get('send_receipt') ? self::EMAIL_LATER : '',
            $order->ReceiptSent || OrderProcessor::config()->get('send_confirmation') => self::EMAIL_SENT,
            default => '',
        };
        if (!$this->IsSuccess()) {
            return $state;
        }

        $wasEmailed = $isEmailed = $state === self::EMAIL_SENT;
        $this->extend('updateIsEmailed', $isEmailed);

        return $isEmailed === $wasEmailed ? $state : ($isEmailed ? self::EMAIL_SENT : '');
    }
}
