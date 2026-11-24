<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Variation\Variation;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\ORM\DataObject;

/**
 * Lets the script add a product without leaving the page: core's product and variation forms are marked for it and
 * answer its request with the updated cart. Every other request is left alone.
 *
 * @extends Extension<AddProductForm&static>
 */
class AddToCartFormExtension extends Extension
{
    protected function updateAddProductForm(): void
    {
        if (CartPart::isEnabled()) {
            $this->getOwner()->setAttribute('data-silvershop-cart-add', 'true');
        }
    }

    protected function updateAddProductFormResponse(
        ?HTTPRequest $request,
        mixed &$response,
        mixed $buyable = null,
        mixed $quantity = null,
        ?Form $form = null
    ): void {
        $this->answer($request, $response, $buyable, $form);
    }

    protected function updateVariationFormResponse(
        ?HTTPRequest $request,
        mixed &$response,
        mixed $buyable = null,
        mixed $quantity = null,
        ?Form $form = null
    ): void {
        $this->answer($request, $response, $buyable, $form);
    }

    private function answer(?HTTPRequest $request, mixed &$response, mixed $buyable, ?Form $form): void
    {
        $fragments = CartFragments::singleton();
        $controller = $this->getOwner()->getController();
        if ($response !== null || !$controller instanceof Controller || !$fragments->isRequested($request)) {
            return;
        }

        $extra = ['added' => $this->title($buyable)];
        if (!$buyable instanceof DataObject) {
            // No such variation: core only tells the form, not the cart.
            $extra = ['added' => '', 'success' => false, 'message' => (string) $form?->getMessage()];
        } elseif (ShoppingCart::singleton()->getMessageType() === 'bad') {
            $extra['added'] = '';
        }

        // The script shows the result; without this the message would turn up on the next form the visitor opens.
        $form?->clearMessage();

        $response = $fragments->response($controller, $request, $extra);
    }

    private function title(mixed $buyable): string
    {
        if ($buyable instanceof Variation) {
            $buyable = $buyable->Product();
        }

        return $buyable instanceof DataObject ? (string) $buyable->getTitle() : '';
    }
}
