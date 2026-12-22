<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Cart\CartFragments;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBField;

/**
 * A placed order in words for the customer: what happens next and the details. The thank-you page and the confirmation
 * email share it, so they say the same. It only says what is known for this order.
 *
 * Extensions: `updateSteps(ArrayList $steps)` (each with a `Name` and a `Text`) and `updateRows(ArrayList $rows)` (see
 * {@see OrderRow}). An extension on this class counts for the page and the email, one on ConfirmationView or OrderEmail
 * only there.
 */
abstract class OrderView extends ModelData
{
    protected Order $order;

    public function __construct(Order $order)
    {
        parent::__construct();
        $this->order = $order;
    }

    /**
     * The payment is being confirmed.
     */
    abstract public function IsPending(): bool;

    public function Order(): Order
    {
        return $this->order;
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
        $steps = ArrayList::create();
        foreach (array_filter(['pay' => $this->howToPay()] + $this->stepTexts()) as $name => $text) {
            $steps->push(ArrayData::create(['Name' => $name, 'Text' => $text]));
        }
        $this->extend('updateSteps', $steps);

        return $steps->count() ? $steps : null;
    }

    /**
     * The order's details, see {@see OrderRow}.
     *
     * @return ArrayList<OrderRow>|null
     */
    public function Rows(): ?ArrayList
    {
        $rows = ArrayList::create();
        foreach ($this->rowList() as $row) {
            if ($row->isFilled()) {
                $rows->push($row);
            }
        }
        $this->extend('updateRows', $rows);

        return $rows->count() ? OrderRow::sorted($rows) : null;
    }

    /**
     * @return array<string, OrderRow> by name
     */
    protected function rowList(): array
    {
        $order = $this->order;
        $details = OrderDetails::singleton();
        $address = $this->deliveryAddress();
        $billing = $details->billingAddress($order);
        $isSame = $address !== [] && $billing !== [] && $details->hasSameAddress($order);
        $rows = [
            $this->deliveryRow(),
            OrderRow::make(
                'delivery-address',
                _t('SilverShop\\Storefront.CheckoutReviewDelivery', 'Delivery address'),
                20,
                $address
            ),
            OrderRow::make(
                'payment',
                _t('SilverShop\\OrderConfirmation.Payment', 'Payment'),
                30,
                $this->paymentLines()
            ),
            OrderRow::make(
                'contact',
                _t('SilverShop\\Storefront.CheckoutReviewContact', 'Contact'),
                40,
                $details->contact($order)
            ),
            OrderRow::make(
                'billing-address',
                _t('SilverShop\\Storefront.CheckoutReviewBilling', 'Billing address'),
                50,
                $isSame
                    ? [_t('SilverShop\\Storefront.CheckoutReviewSameAddress', 'Same as the delivery address')]
                    : $billing
            ),
            OrderRow::make(
                'gift',
                _t('SilverShop\\Storefront.CheckoutReviewGift', 'Gift'),
                60,
                $details->gift($order)
            ),
            OrderRow::make(
                'notes',
                _t('SilverShop\\Storefront.CheckoutSectionNotes', 'Order notes'),
                70,
                [trim((string) $order->Notes)]
            ),
        ];

        return array_combine(array_map(static fn (OrderRow $row): string => (string) $row->Name, $rows), $rows);
    }

    /**
     * The shipping method with the chosen date and time, or else the shop's own description ("1 to 2 working days"),
     * and where to pick the order up.
     */
    protected function deliveryRow(): OrderRow
    {
        $details = OrderDetails::singleton();
        $method = $details->shippingMethod($this->order);
        $lines = $method ? [(string) $method->Name] : [];
        $moment = $details->moment($this->order);
        $lines[] = $moment !== '' ? $moment : trim((string) $method?->Description);
        $html = $details->html(array_values(array_filter($lines)));

        $store = $details->deliveryPlace($this->order);
        if ($store !== '') {
            $html->setValue($html->getValue() . '<br>' . $store);
        }

        return OrderRow::create([
            'Name' => 'delivery',
            'Label' => _t('SilverShop\\Storefront.CheckoutReviewShipping', 'Delivery'),
            'Sort' => 10,
            'Value' => $html,
        ]);
    }

    /**
     * @return array<int, string>
     */
    protected function deliveryAddress(): array
    {
        return $this->hasDelivery() ? OrderDetails::singleton()->deliveryAddress($this->order) : [];
    }

    protected function payment(): OrderPayment
    {
        return OrderPayment::of($this->order, $this->IsPending());
    }

    /**
     * The payment in words: how, and what is paid or still to pay.
     *
     * @return array<int, string>
     */
    protected function paymentLines(): array
    {
        $payment = $this->payment();

        return array_values(array_filter([$payment->method, $this->paymentState($payment)]));
    }

    protected function paymentState(OrderPayment $payment): string
    {
        $open = ['amount' => OrderDetails::singleton()->money($payment->open)];

        return match ($payment->state) {
            OrderPayment::PENDING => _t('SilverShop\\Storefront.AwaitingConfirmation', 'Awaiting confirmation'),
            OrderPayment::REFUNDED => _t('SilverShop\\Storefront.ConfirmationRefunded', 'Refunded'),
            OrderPayment::FREE => _t('SilverShop\\Storefront.Free', 'Free'),
            OrderPayment::PAID => _t('SilverShop\\Storefront.StepPaid', 'Paid'),
            OrderPayment::RESERVED => _t('SilverShop\\Storefront.ConfirmationReserved', '{amount} reserved', $open),
            default => _t('SilverShop\\Storefront.ConfirmationToPay', 'Still to pay: {amount}', $open),
        };
    }

    /**
     * False for an order with nothing to deliver, such as only downloads or courses.
     */
    protected function hasDelivery(): bool
    {
        return OrderDetails::singleton()->hasDelivery($this->order);
    }

    protected function isPickup(): bool
    {
        return OrderDetails::singleton()->isPickup($this->order);
    }

    /**
     * The shop's own text for a payment method that is settled outside the shop: the account number, the term
     * (silvershop-suite/order-confirmation, `PaymentText.texts`). Only while something is still to pay.
     */
    protected function howToPay(): string
    {
        return $this->order->hasMethod('PaymentText') ? trim((string) $this->order->PaymentText()) : '';
    }

    /**
     * @return array<string, string> by name; an empty one is left out
     */
    protected function stepTexts(): array
    {
        $order = $this->order;
        $status = (string) $order->Status;
        // silvershop-suite/click-and-collect and silvershop-suite/delivery-scheduling keep when the shop did this.
        $is = static fn (string $method): bool => $order->hasMethod($method) && (bool) $order->$method();
        if ($status === 'Complete' || $is('IsCollected') || !$this->hasDelivery()) {
            return [];
        }
        if ($this->isPickup()) {
            if ($is('IsReadyForPickup')) {
                return [
                    'ready' => _t(
                        'SilverShop\\Storefront.ConfirmationStepReady',
                        'Your order is ready to be picked up.'
                    ),
                ];
            }
        } elseif ($status === 'Sent' || $order->Dispatched || $is('IsOutForDelivery')) {
            return ['sent' => _t('SilverShop\\Storefront.ConfirmationStepSent', 'Your order is on its way.')];
        }

        return [
            'prepare' => $this->IsPending()
                ? _t(
                    'SilverShop\\Storefront.ConfirmationStepPreparePending',
                    'As soon as the payment is confirmed, we prepare your order.'
                )
                : _t('SilverShop\\Storefront.ConfirmationStepPrepare', 'We prepare your order.'),
            'hand-over' => $this->handOver(),
        ];
    }

    /**
     * How and when the customer gets the order, as far as that is known.
     */
    protected function handOver(): string
    {
        $details = OrderDetails::singleton();
        $moment = str_replace(' · ', ', ', $details->moment($this->order));
        $asap = $details->isAsap($this->order);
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

        return $details->shippingMethod($this->order)
            ? _t('SilverShop\\Storefront.ConfirmationStepSend', 'We send it to the delivery address.')
            : '';
    }
}
