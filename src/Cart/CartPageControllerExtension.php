<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Discounts\Checkout\AppliedCouponCodes;
use SilverShop\Discounts\Form\CouponForm;
use SilverShop\Forms\CartEditField;
use SilverShop\Forms\CartForm;
use SilverShop\Model\Buyable;
use SilverShop\Model\Order;
use SilverShop\Page\CartPageController;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\Security\SecurityToken;

/**
 * Renders core's cart form with this part's templates and answers the script with the updated cart, in the same
 * request as the change itself.
 *
 * @extends Extension<CartPageController&static>
 */
class CartPageControllerExtension extends Extension
{
    /**
     * The coupon form of silvershop/discounts.
     */
    private const COUPON_FORM = CouponForm::class;

    private static array $allowed_actions = [
        'fragments',
        'measure',
        'CouponForm',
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

    /**
     * Another amount for a line sold by measure (silvershop-suite/decimal-quantity): cart page link + `/measure/ID`,
     * with the same rules and texts as the product page. "1,5" and "1.5" are the same here. The module's own address
     * takes "1,5" for 1, rounds what doesn't fit without saying so, and doesn't know an engraved line from a plain one.
     */
    public function measure(HTTPRequest $request): HTTPResponse|string
    {
        $page = $this->getOwner();
        $line = CartPart::isEnabled() ? ShoppingCart::curr()?->Items()->byID((int) $request->param('ID')) : null;
        $buyable = $line?->Buyable();
        $measure = $buyable instanceof DataObject ? Measure::of($buyable) : null;
        if (!$buyable instanceof Buyable || !$measure) {
            return $page->httpError(404);
        }
        if (
            SecurityToken::is_enabled()
            && !CartPageController::config()->get('disable_security_token')
            && !SecurityToken::inst()->checkRequest($request)
        ) {
            return $page->httpError(400);
        }

        $amount = $measure->read((string) $request->requestVar('quantitydecimal'));
        $error = $measure->error($amount);
        if ($error === '') {
            // The module keeps the exact amount under this name; core counts whole ones, for the stock too.
            ShoppingCart::singleton()->setQuantity(
                $buyable,
                (int) max(1, ceil((float) $amount)),
                ['quantitydecimal' => $amount] + $line->uniquedata()
            );
        }
        $fragments = CartFragments::singleton();
        if ($fragments->isRequested($request)) {
            $refused = ['success' => false, 'message' => $error, 'messageType' => 'bad'];

            return $fragments->response($page, $request, $error === '' ? [] : $refused);
        }
        $cart = ShoppingCart::singleton();
        $message = $cart->getMessageType() === 'bad' ? (string) $cart->getMessage() : '';
        if ($error . $message !== '') {
            $page->CartForm()->sessionMessage($error ?: $message, 'bad');
        }

        return $page->redirect($page->Link());
    }

    /**
     * The coupon form of silvershop/discounts on the cart page; null without that module or with an empty cart.
     */
    public function CouponForm(): ?Form
    {
        $order = ShoppingCart::curr();
        if (!CartPart::isEnabled() || !class_exists(self::COUPON_FORM) || !$order instanceof Order) {
            return null;
        }

        $form = CouponForm::create($this->getOwner(), 'CouponForm', $order);
        $form->setTemplate('SilverShop/Storefront/Cart/CartCouponForm');

        return $form;
    }

    /**
     * Whether the coupon form should be unfolded: a code is applied, or the last one was refused.
     */
    public function CouponFormOpen(): bool
    {
        $form = $this->CouponForm();
        if ($form === null) {
            return false;
        }

        foreach ($form->Fields()->dataFields() as $field) {
            if ((string) $field->getMessage() !== '') {
                return true;
            }
        }

        return $this->AppliedCoupons()->exists();
    }

    /**
     * The coupon codes on this cart, each with its Code and what its remove form needs (Link, SecurityID).
     *
     * @return ArrayList<ArrayData>
     */
    public function AppliedCoupons(): ArrayList
    {
        $list = ArrayList::create();
        $form = $this->CouponForm();
        if ($form !== null) {
            foreach (AppliedCouponCodes::get() as $code) {
                $list->push(ArrayData::create([
                    'Code' => $code,
                    'Link' => $form->FormAction(),
                    'SecurityID' => $form->getSecurityToken()->getValue(),
                ]));
            }
        }

        return $list;
    }

    /**
     * What the discounts on this cart add up to; null when there are none.
     */
    public function CartSavings(): ?DBField
    {
        $order = ShoppingCart::curr();
        $savings = 0.0;
        if ($order instanceof Order) {
            foreach ($order->Modifiers() as $modifier) {
                // Amount is always positive; Type holds the direction.
                if ((string) $modifier->Type === 'Deductable') {
                    $savings += (float) $modifier->Amount;
                }
            }
        }

        return $savings > 0 ? DBField::create_field('Currency', round($savings, 2)) : null;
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
