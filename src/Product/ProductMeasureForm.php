<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Buyable;
use SilverShop\Page\CartPageController;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\RequestHandler;
use SilverStripe\Core\Validation\ValidationException;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\FieldList;
use SilverStripe\ORM\DataObject;

/**
 * Core's product form for a product sold by measure (silvershop-suite/decimal-quantity), so the fields of other modules
 * (engraving) come along. The module's own address for this takes nothing but the amount.
 */
class ProductMeasureForm extends AddProductForm
{
    private const QUANTITY = 'Quantity';

    protected function getFormFields(RequestHandler $controller): FieldList
    {
        $fields = parent::getFormFields($controller);
        $measure = $controller instanceof ProductController ? Measure::of($controller->data()) : null;
        if ($measure) {
            $title = (string) $fields->dataFieldByName(self::QUANTITY)?->Title();
            $fields->replaceField(self::QUANTITY, ProductMeasureField::create(self::QUANTITY, $title, $measure));
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $data
     * @param AddProductForm $form
     */
    public function addtocart(array $data, $form): HTTPResponse|string|null
    {
        $buyable = $this->getBuyable($data);
        $measure = $buyable instanceof DataObject ? Measure::of($buyable) : null;
        if (!$buyable instanceof Buyable || !$measure) {
            return parent::addtocart($data, $form);
        }

        $cart = ShoppingCart::singleton();
        $line = $this->prepareSaveableData($data, $buyable);
        // The text the customer typed isn't the number of the line.
        unset($line[self::QUANTITY]);
        $existing = $cart->findLineItem($buyable, $line);
        $inCart = (float) $existing?->Quantity;
        $amount = $inCart + (float) $measure->read((string) ($data[self::QUANTITY] ?? ''));
        if ($existing && $measure->maximum !== null && $amount > $measure->maximum) {
            $this->refuse($measure->textHigh() . '. ' . _t(
                'SilverShop\Storefront.MeasureInCart',
                'Already in the cart: {amount}',
                ['amount' => $measure->text($inCart)]
            ));
        }

        // The module keeps the exact amount under this name; core counts whole ones, for the stock too.
        $whole = (int) max(1, ceil($amount));
        $line = ['quantitydecimal' => $amount] + $line;
        // A new line has to be added: that is when other modules save what is special about it, like an engraving.
        $isAdded = (bool) ($existing
            ? $cart->setQuantity($buyable, $whole, $line)
            : $cart->add($buyable, $whole, $line));
        if (!CartPageController::config()->get('direct_to_cart_page')) {
            $form->sessionMessage(
                $isAdded
                    ? _t('SilverShop\Cart\ShoppingCart.ItemAdded', 'Item has been added successfully.')
                    : (string) $cart->getMessage(),
                $cart->getMessageType()
            );
        }

        $request = $this->getRequest();
        $response = null;
        $this->extend('updateAddToCart', $form, $buyable);
        $this->extend('updateAddProductFormResponse', $request, $response, $buyable, $whole, $form);

        return $response ?: CartPageController::direct($cart->getMessageType());
    }

    private function refuse(string $message): never
    {
        throw ValidationException::create(ValidationResult::create()->addFieldError(self::QUANTITY, $message));
    }
}
