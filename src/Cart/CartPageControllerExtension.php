<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Forms\CartEditField;
use SilverShop\Forms\CartForm;
use SilverShop\Page\CartPageController;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Extension;

/**
 * Renders core's cart form with this part's templates and answers the script with the updated cart, in the same
 * request as the change itself.
 *
 * @extends Extension<CartPageController&static>
 */
class CartPageControllerExtension extends Extension
{
    private static array $allowed_actions = [
        'fragments',
    ];

    /**
     * The current cart for the script: cart page link + `/fragments`.
     */
    public function fragments(HTTPRequest $request): HTTPResponse
    {
        if (!CartPart::isEnabled()) {
            return $this->getOwner()->httpError(404);
        }

        return CartFragments::singleton()->response($this->getOwner(), $request);
    }

    protected function updateCartForm(CartForm $form): void
    {
        if (!CartPart::isEnabled()) {
            return;
        }

        $form->setTemplate('SilverShop/Storefront/Cart/CartForm');
        $items = $form->Fields()->dataFieldByName('Items');
        if ($items instanceof CartEditField) {
            $items->setTemplate('SilverShop/Storefront/Cart/CartLines');
        }
    }

    protected function updateAddResponse(HTTPRequest $request, ?HTTPResponse &$response): void
    {
        $this->answer($request, $response);
    }

    protected function updateRemoveResponse(HTTPRequest $request, ?HTTPResponse &$response): void
    {
        $this->answer($request, $response);
    }

    protected function updateRemoveAllResponse(HTTPRequest $request, ?HTTPResponse &$response): void
    {
        $this->answer($request, $response);
    }

    protected function updateSetQuantityResponse(HTTPRequest $request, ?HTTPResponse &$response): void
    {
        $this->answer($request, $response);
    }

    private function answer(HTTPRequest $request, ?HTTPResponse &$response): void
    {
        $fragments = CartFragments::singleton();
        if ($response === null && $fragments->isRequested($request)) {
            $response = $fragments->response($this->getOwner(), $request);
        }
    }
}
