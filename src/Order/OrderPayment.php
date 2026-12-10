<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Order;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\Omnipay\Model\Payment;

/**
 * How an order is paid and what is still to pay.
 */
final class OrderPayment
{
    /** The payment is being confirmed. */
    public const PENDING = 'pending';

    public const REFUNDED = 'refunded';

    /** There is nothing to pay. */
    public const FREE = 'free';

    public const PAID = 'paid';

    /** Reserved on the customer's card, and charged later. */
    public const RESERVED = 'reserved';

    /** Still to pay, completely or partly. */
    public const OPEN = 'open';

    /**
     * @param string $method The payment method's name, empty when there is no payment yet
     * @param bool $isManual A method that is settled outside the shop: invoice, bank transfer, at the counter
     */
    public function __construct(
        public readonly string $state,
        public readonly string $method = '',
        public readonly bool $isManual = false,
        public readonly float $total = 0,
        public readonly float $paid = 0,
        public readonly float $open = 0
    ) {
    }

    public static function of(Order $order, bool $isPending = false): self
    {
        /** @var Payment|null $payment */
        $payment = $order->Payments()
            ->exclude('Status', ['Created', 'Void'])
            ->sort(['Created' => 'DESC', 'ID' => 'DESC'])
            ->first();
        $isManual = $payment && GatewayInfo::isManual($payment->Gateway);
        $total = (float) $order->GrandTotal();
        $paid = (float) $order->TotalPaid();
        $open = (float) $order->TotalOutstanding(false);

        $state = match (true) {
            $isPending => self::PENDING,
            $payment?->Status === 'Refunded' && $paid <= 0 => self::REFUNDED,
            $total <= 0 => self::FREE,
            $order->IsPaid() || $open <= 0 => self::PAID,
            $payment?->Status === 'Authorized' && !$isManual => self::RESERVED,
            default => self::OPEN,
        };

        return new self(
            $state,
            $payment ? (string) GatewayInfo::niceTitle($payment->Gateway) : '',
            $isManual,
            $total,
            $paid,
            $open
        );
    }
}
