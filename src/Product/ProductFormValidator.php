<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Forms\VariationForm;
use SilverShop\Model\Variation\Variation;
use SilverShop\StorefrontComponents\Card\Stock;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;

/**
 * The product form's own check, and what core leaves to the browser: every option chosen, the required fields of other
 * modules filled in on a product with variations too, and at least one (core takes "add 0" as "remove from the cart").
 */
class ProductFormValidator extends RequiredFieldsValidator
{
    private RequiredFieldsValidator $own;

    public function __construct(RequiredFieldsValidator $own)
    {
        parent::__construct($own->getRequired());
        $this->own = $own;
    }

    public function setForm(Form $form): static
    {
        $this->own->setForm($form);

        return parent::setForm($form);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function php($data): bool
    {
        // One kind of message at a time: the form's own check may look at the required fields again.
        if (!parent::php($data)) {
            return false;
        }
        if ((int) ($data['Quantity'] ?? 1) < 1) {
            $this->validationError('Quantity', _t('SilverShop\Storefront.ProductQuantityMinimum', 'Choose at least 1'));

            return false;
        }

        $result = $this->own->validate();
        $this->result->combineAnd($result);
        if (!$result->isValid()) {
            return false;
        }

        $variation = $this->variation();
        if ($variation && !$variation->canPurchase() && Stock::isSoldOut($variation)) {
            $this->validationError('', _t('SilverShop\Storefront.ProductChoiceSoldOut', 'This choice is sold out'));

            return false;
        }

        return true;
    }

    private function variation(): ?Variation
    {
        $form = $this->getForm();
        $buyable = $form instanceof VariationForm
            ? $form->getBuyable($form->getController()->getRequest()->postVars())
            : null;

        return $buyable instanceof Variation ? $buyable : null;
    }
}
