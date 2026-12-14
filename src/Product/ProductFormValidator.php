<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\ProductStatus;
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
        $errors = $this->bundle()?->errors($data) ?? [];
        foreach ($errors as $name => $error) {
            $this->validationError($name, $error);
        }
        if ($errors !== []) {
            return false;
        }
        $error = $this->quantityError((int) ($data['Quantity'] ?? 1));
        if ($error !== '') {
            $this->validationError('Quantity', $error);

            return false;
        }

        $result = $this->own->validate();
        $this->result->combineAnd($result);
        if (!$result->isValid()) {
            return false;
        }

        $variation = $this->variation();
        if ($variation && !ProductStatus::of($variation)->canPurchase() && Stock::isSoldOut($variation)) {
            $this->validationError('', _t('SilverShop\Storefront.ProductChoiceSoldOut', 'This choice is sold out'));

            return false;
        }

        return true;
    }

    /**
     * Also what only the browser checks: the lowest and highest number of the field.
     */
    private function quantityError(int $quantity): string
    {
        $field = $this->getForm()->Fields()->dataFieldByName('Quantity');
        // An amount by measure has its own check.
        if ($field instanceof ProductMeasureField) {
            return '';
        }
        $maximum = (int) $field?->getAttribute('max');

        return match (true) {
            $quantity < max(1, (int) $field?->getAttribute('min')) =>
                (string) $field?->getAttribute(ProductFormExtension::TEXT_LOW)
                    ?: _t('SilverShop\Storefront.ProductQuantityMinimum', 'Choose at least 1'),
            $maximum > 0 && $quantity > $maximum => (string) $field->getAttribute(ProductFormExtension::TEXT_HIGH),
            default => '',
        };
    }

    private function bundle(): ?ProductBundle
    {
        $controller = $this->getForm()->getController();
        $product = $controller instanceof ProductController ? $controller->data() : null;

        return $product instanceof Product ? ProductBundle::of($product) : null;
    }

    /**
     * The chosen size, colour or date.
     */
    private function variation(): ?Variation
    {
        $form = $this->getForm();
        $buyable = $form instanceof AddProductForm
            ? $form->getBuyable($form->getController()->getRequest()->postVars())
            : null;

        return $buyable instanceof Variation ? $buyable : null;
    }
}
