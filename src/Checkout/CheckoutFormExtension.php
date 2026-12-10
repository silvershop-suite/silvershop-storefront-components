<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The checkout form as the part shows it: each error at its own field, and a list of them at the top with a link to
 * each field.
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
        $this->placeErrors();
        foreach ($this->refusedFields() as $field) {
            $field->setAttribute('aria-invalid', 'true');
        }

        return $this->getOwner()->setTemplate(self::TEMPLATE);
    }

    /**
     * Silverstripe puts the errors of a refused form on its fields while it creates the form. Fields that another
     * module adds after that (a VAT number, gift options, a delivery time) don't exist yet at that moment, so their
     * errors end up on the form as a whole. Move those to their field.
     */
    private function placeErrors(): void
    {
        $form = $this->getOwner();
        $remaining = [];
        $moved = false;
        foreach ($form->getSessionValidationResult()?->getMessages() ?? [] as $message) {
            $name = (string) $message['fieldName'];
            $field = $name === '' ? null : $form->Fields()->dataFieldByName($name);
            if ($field === null) {
                $remaining[] = $message;
            } elseif ((string) $field->getMessage() === '') {
                $field->setMessage($message['message'], $message['messageType'], $message['messageCast']);
                $moved = true;
            }
        }
        if (!$moved) {
            return;
        }

        $form->setMessage('');
        foreach ($remaining as $message) {
            $form->appendMessage($message['message'], $message['messageType'], $message['messageCast'], true);
        }
    }

    public function SilverShopCheckoutErrors(): ?ArrayList
    {
        $errors = ArrayList::create();
        foreach ($this->refusedFields() as $field) {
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

    /**
     * @return list<FormField>
     */
    private function refusedFields(): array
    {
        return array_values(array_filter(
            $this->getOwner()->Fields()->dataFields(),
            static fn (FormField $field): bool => $field->getMessageType() !== 'good'
                && trim(strip_tags((string) $field->getMessage())) !== ''
        ));
    }
}
