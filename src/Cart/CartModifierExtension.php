<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Model\Modifiers\OrderModifier;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverStripe\Core\Extension;

/**
 * Lets the cart say that shipping isn't known yet, or leave it out with nothing to deliver, instead of showing a zero
 * amount.
 *
 * @extends Extension<OrderModifier&static>
 */
class CartModifierExtension extends Extension
{
    /**
     * True for a shipping line while the customer hasn't chosen a shipping method. Never for a placed order.
     */
    public function IsShippingPending(): bool
    {
        $order = $this->getOwner()->Order();

        return $this->isShipping() && $order->exists() && $order->IsCart() && !$order->getField('ShippingMethodID');
    }

    /**
     * True for the shipping line of an order with nothing to deliver: the totals leave it out. Not when something was
     * charged for it.
     */
    public function IsShippingLeftOut(): bool
    {
        $modifier = $this->getOwner();
        $order = $modifier->Order();

        return $this->isShipping() && $order->exists() && (float) $modifier->Amount === 0.0
            && !OrderDetails::singleton()->hasDelivery($order);
    }

    private function isShipping(): bool
    {
        foreach ((array) CartPart::config()->get('shipping_modifiers') as $class) {
            if (is_a($this->getOwner(), $class)) {
                return true;
            }
        }

        return false;
    }
}
