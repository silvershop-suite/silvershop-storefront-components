<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Order;
use SilverStripe\Core\Injector\Injectable;

/**
 * Where a placed order stands, in words for the customer, instead of core's status names: only what the shop really
 * recorded. Used by the account's order list and order page, and by the guest's order page.
 *
 * The states, from first to last match: cancelled, withdrawn (silvershop-suite/withdrawal), refunded, picked up,
 * delivered, ready for pick-up (silvershop-suite/click-and-collect), on its way, waiting for confirmation (a payment
 * that is being confirmed), waiting for payment, being prepared. An order paid later (on invoice) is being prepared;
 * {@see self::text()} adds what is still to pay.
 *
 * Extension on the order: `updateState(Order $order, string &$state)`, for a module with a state of its own.
 */
class OrderStatus
{
    use Injectable;

    public const CANCELLED = 'cancelled';

    public const WITHDRAWN = 'withdrawn';

    public const REFUNDED = 'refunded';

    public const PICKED_UP = 'picked-up';

    public const DELIVERED = 'delivered';

    /** Done, for an order that is neither sent nor picked up: a download, a course. */
    public const COMPLETE = 'complete';

    public const READY = 'ready';

    public const SENT = 'sent';

    public const PENDING = 'pending';

    public const UNPAID = 'unpaid';

    public const PREPARING = 'preparing';

    /**
     * One of the constants.
     */
    public function state(Order $order): string
    {
        $status = (string) $order->Status;
        // Fields and methods of silvershop-suite/withdrawal, click-and-collect and delivery-scheduling.
        $is = static fn (string $method): bool => $order->hasMethod($method) && (bool) $order->$method();
        $isPickup = OrderDetails::singleton()->isPickup($order);
        $payment = OrderPayment::of($order, $this->isPending($order));

        $state = match (true) {
            in_array($status, ['MemberCancelled', 'AdminCancelled'], true) => self::CANCELLED,
            $is('HasConfirmedWithdrawal') => self::WITHDRAWN,
            $payment->state === OrderPayment::REFUNDED => self::REFUNDED,
            $is('IsCollected') => self::PICKED_UP,
            $status === 'Complete' && $isPickup => self::PICKED_UP,
            $status === 'Complete' => $this->isSent($order) ? self::DELIVERED : self::COMPLETE,
            $order->hasField('DeliveredAt') && (string) $order->getField('DeliveredAt') !== '' => self::DELIVERED,
            $isPickup && $is('IsReadyForPickup') => self::READY,
            !$isPickup && ($status === 'Sent' || (string) $order->Dispatched !== '' || $is('IsOutForDelivery'))
                => self::SENT,
            $payment->state === OrderPayment::PENDING => self::PENDING,
            $payment->state === OrderPayment::OPEN && !$payment->isManual => self::UNPAID,
            default => self::PREPARING,
        };
        $order->extend('updateState', $order, $state);

        return $state;
    }

    /**
     * The state in a few words: "Being prepared", "On its way". An order paid later says what is still to pay.
     */
    public function text(Order $order): string
    {
        $state = $this->state($order);
        $text = $this->label($state);
        $payment = OrderPayment::of($order);
        if ($state === self::PREPARING && $payment->state === OrderPayment::OPEN) {
            return _t(
                'SilverShop\\Storefront.OrderStateToPay',
                '{state}, still to pay {amount}',
                ['state' => $text, 'amount' => OrderDetails::singleton()->money($payment->open)]
            );
        }

        return $text;
    }

    public function label(string $state): string
    {
        return match ($state) {
            self::CANCELLED => _t('SilverShop\\Storefront.OrderState_cancelled', 'Cancelled'),
            self::WITHDRAWN => _t('SilverShop\\Storefront.OrderState_withdrawn', 'Withdrawn'),
            self::REFUNDED => _t('SilverShop\\Storefront.OrderState_refunded', 'Refunded'),
            self::PICKED_UP => _t('SilverShop\\Storefront.OrderState_pickedup', 'Picked up'),
            self::DELIVERED => _t('SilverShop\\Storefront.OrderState_delivered', 'Delivered'),
            self::COMPLETE => _t('SilverShop\\Storefront.OrderState_complete', 'Complete'),
            self::READY => _t('SilverShop\\Storefront.OrderState_ready', 'Ready for pick-up'),
            self::SENT => _t('SilverShop\\Storefront.OrderState_sent', 'On its way'),
            self::PENDING => _t('SilverShop\\Storefront.OrderState_pending', 'Waiting for confirmation'),
            self::UNPAID => _t('SilverShop\\Storefront.OrderState_unpaid', 'Waiting for payment'),
            self::PREPARING => _t('SilverShop\\Storefront.OrderState_preparing', 'Being prepared'),
            default => ucfirst(str_replace('-', ' ', $state)),
        };
    }

    /**
     * For the colour of the state: good (done), wait (the customer waits for the shop or the bank), act (the customer
     * can do something: pay, pick up) or neutral.
     */
    public function tone(string $state): string
    {
        return match ($state) {
            self::PICKED_UP, self::DELIVERED, self::COMPLETE => 'good',
            self::READY, self::UNPAID => 'act',
            self::CANCELLED, self::WITHDRAWN, self::REFUNDED => 'neutral',
            default => 'wait',
        };
    }

    /**
     * A payment that is being confirmed, and nothing paid yet (as silvershop-suite/order-confirmation decides it).
     */
    public function isPending(Order $order): bool
    {
        return !$order->IsPaid() && $order->hasMethod('HasPendingPayments') && (bool) $order->HasPendingPayments();
    }

    /**
     * An order that goes to an address: not one without a delivery (a download, a course).
     */
    private function isSent(Order $order): bool
    {
        return OrderDetails::singleton()->deliveryAddress($order) !== []
            || OrderDetails::singleton()->shippingMethod($order) !== null;
    }
}
