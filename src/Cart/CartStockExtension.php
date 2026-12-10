<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Cart\CartItemModificationContext;
use SilverShop\Cart\CartItemModificationOutcome;
use SilverShop\Model\Order;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverStripe\Core\Extension;
use SilverStripe\Security\Security;

/**
 * More than there are (silvershop/stock), on the product page or in the cart: says how many there are. Core refuses it
 * too, but with "This Product cannot be purchased", although fewer can.
 *
 * @extends Extension<Order&static>
 */
class CartStockExtension extends Extension
{
    protected function updateCartItemModification(
        CartItemModificationContext $context,
        CartItemModificationOutcome $outcome
    ): void {
        $buyable = $context->buyable;
        $quantity = $outcome->lineQuantityAfter ?? $context->proposedLineTotalQuantity;
        if (
            $outcome->abort
            || $context->operation === CartItemModificationContext::OP_REMOVE
            || (!$buyable instanceof Product && !$buyable instanceof Variation)
            || (!CartPart::isEnabled() && !ProductPart::isEnabled())
            || $buyable->canPurchase(Security::getCurrentUser(), $quantity)
        ) {
            return;
        }

        $message = ProductStatus::of($buyable)->shortage($quantity);
        if ($message !== '') {
            $outcome->abort = true;
            $outcome->message = $message;
            $outcome->messageType = 'bad';
        }
    }
}
