<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverStripe\Core\Extension;

/**
 * An order with nothing to deliver ({@see OrderDelivery}), for core and silvershop/shipping.
 *
 * @extends Extension<Order&static>
 */
class OrderDeliveryExtension extends Extension
{
    /**
     * silvershop/shipping 3.3 and later: no shipping method has to be chosen.
     */
    protected function updateNeedsShippingMethod(bool &$needed): void
    {
        if ($needed && !OrderDelivery::singleton()->isNeeded($this->getOwner())) {
            $needed = false;
        }
    }

    /**
     * The checkout asked one address, as the billing address. Core saves it as the delivery address, and a changed one
     * as a new address: the billing address goes along. The order has the address already; core passes none for one
     * from the address book.
     */
    protected function onSetShippingAddress(): void
    {
        $order = $this->getOwner();
        if (
            CheckoutPart::isEnabled()
            && (int) $order->BillingAddressID !== (int) $order->ShippingAddressID
            && !OrderDelivery::singleton()->isNeeded($order)
        ) {
            $order->BillingAddressID = $order->ShippingAddressID;
            $order->write();
        }
    }
}
