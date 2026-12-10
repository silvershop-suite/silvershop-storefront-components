<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Model\Modifiers\OrderModifier;
use SilverStripe\Core\Extension;

/**
 * Lets the cart say that shipping isn't known yet, instead of showing a zero amount.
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
        $modifier = $this->getOwner();
        $order = $modifier->Order();
        foreach ((array) CartPart::config()->get('shipping_modifiers') as $class) {
            if (is_a($modifier, $class)) {
                return $order->exists() && $order->IsCart() && !$order->getField('ShippingMethodID');
            }
        }

        return false;
    }
}
