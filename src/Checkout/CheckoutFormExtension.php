<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Forms\CheckoutForm;
use SilverShop\StorefrontComponents\Form\Autofill;
use SilverShop\StorefrontComponents\Form\FormErrors;
use SilverShop\StorefrontComponents\Order\OrderDelivery;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The checkout form as the part shows it: each field says what it is for the browser's autofill, each error stands at
 * its own field, and a list of them at the top with a link to each field.
 *
 * @extends Extension<Form&static>
 */
class CheckoutFormExtension extends Extension
{
    public const TEMPLATE = 'SilverShop/Storefront/Checkout/CheckoutForm';

    /**
     * The form, ready to show with the part's template.
     */
    public function SilverShopCheckoutForm(): Form
    {
        $this->oneAddress();
        Autofill::singleton()->checkout($this->getOwner());
        FormErrors::showAtFields($this->getOwner());

        return $this->getOwner()->setTemplate(self::TEMPLATE);
    }

    /**
     * With nothing to deliver the address step asks the billing address, so not whether that is another one. Here,
     * because core adds that box after its hooks for the form.
     */
    private function oneAddress(): void
    {
        $form = $this->getOwner();
        if ($form instanceof CheckoutForm && !OrderDelivery::singleton()->isNeeded($form->getConfig()->getOrder())) {
            $form->Fields()->removeByName('SeperateBilling');
        }
    }

    public function SilverShopCheckoutErrors(): ?ArrayList
    {
        $errors = ArrayList::create();
        foreach (FormErrors::refusedFields($this->getOwner()) as $field) {
            $errors->push(ArrayData::create([
                'ID' => $field->ID(),
                'Link' => $this->pageAddress() . '#' . $field->ID(),
                'Message' => trim(strip_tags((string) $field->getMessage())),
            ]));
        }

        return $errors->count() ? $errors : null;
    }

    /**
     * The address of this page exactly as the browser has it. Sites usually have a base tag, and with that a bare
     * "#field" link goes to the home page; a different spelling of the address would load the page again, without the
     * errors.
     */
    private function pageAddress(): string
    {
        $address = (string) ($_SERVER['REQUEST_URI'] ?? '');

        // one slash at the start: "//host" would be another site
        return $address === '' ? '' : '/' . ltrim($address, '/');
    }
}
