<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;

/**
 * Whether there is something to deliver in an order. Not with only downloads, gift vouchers or courses: then the
 * checkout asks one address (for the invoice) and no delivery method, and nothing says when or where the order arrives.
 *
 * A module says it for its own lines with an extension on OrderItem: `updateNeedsDelivery(bool &$needed)`.
 */
class OrderDelivery
{
    use Configurable;
    use Injectable;

    /**
     * Product classes that are never delivered: a gift voucher goes by email.
     *
     * @var array<int, string>
     */
    private static array $without_delivery = [
        'SilverShop\\Discounts\\Page\\GiftVoucherProduct',
    ];

    /**
     * What a customer can have chosen for the delivery while there was something to deliver, and what it is without:
     * silvershop/shipping and silvershop-suite/delivery-scheduling.
     *
     * @var array<string, mixed> field on the order => value
     */
    private static array $delivery_fields = [
        'ShippingMethodID' => 0,
        'ShippingTotal' => 0,
        'RequestedDate' => null,
        'DeliverySlotID' => 0,
        'IsAsap' => false,
    ];

    /**
     * True when at least one line has to be delivered, and for an empty cart.
     */
    public function isNeeded(Order $order): bool
    {
        $lines = 0;
        foreach ($order->Items() as $item) {
            if ($this->isDelivered($item)) {
                return true;
            }
            $lines++;
        }

        return $lines === 0;
    }

    /**
     * Forget what was chosen for the delivery, when what had to be delivered is out of the cart again. The one address
     * that is left is the billing address.
     */
    public function clear(Order $order): void
    {
        if (!$order->IsCart() || $this->isNeeded($order)) {
            return;
        }
        $values = (array) static::config()->get('delivery_fields');
        if ((int) $order->ShippingAddressID > 0) {
            $values['BillingAddressID'] = (int) $order->ShippingAddressID;
        }
        $isChanged = false;
        foreach ($values as $field => $value) {
            if ($order->hasDatabaseField($field) && $order->getField($field) != $value) {
                $order->setField($field, $value);
                $isChanged = true;
            }
        }
        if ($isChanged) {
            // Saved before it is calculated: the shipping line reads the costs from the order in the database.
            $order->write();
            $order->calculate();
            $order->write();
        }
    }

    private function isDelivered(OrderItem $item): bool
    {
        $buyable = $item->Buyable();
        $product = $item->hasMethod('Product') ? $item->Product() : null;
        $needed = true;
        foreach (array_filter([$buyable, $product]) as $record) {
            // silvershop-suite/downloads
            if ($record->hasMethod('isDigital') && $record->isDigital()) {
                $needed = false;
            }
            foreach ((array) static::config()->get('without_delivery') as $class) {
                $needed = $needed && !is_a($record, (string) $class);
            }
        }
        $item->extend('updateNeedsDelivery', $needed);

        return $needed;
    }
}
