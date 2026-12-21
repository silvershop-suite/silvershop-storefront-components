<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Form;

use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\ConfirmedPasswordField;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\PasswordField;

/**
 * Says what core's name and address fields are for, so the browser, a password manager or assistive technology can fill
 * them in: `autocomplete` on each field that has none yet.
 *
 * Without "shipping" or "billing" in front, and nothing on a separate house number (there is no token for one): with
 * either of them Chrome fills in the street and leaves the house number empty.
 */
class Autofill
{
    use Injectable;

    /**
     * A field's name => its token.
     */
    public const FIELDS = [
        'FirstName' => 'given-name',
        'Surname' => 'family-name',
        'Email' => 'email',
        'Phone' => 'tel',
        'Company' => 'organization',
        'Address' => 'address-line1',
        'AddressLine2' => 'address-line2',
        'City' => 'address-level2',
        'State' => 'address-level1',
        'PostalCode' => 'postal-code',
        'Country' => 'country',
    ];

    /**
     * The checkout components that ask for the customer's own details. Another one may ask for somebody else's (who
     * attends a course), which should not start with the customer's.
     */
    private const COMPONENTS = [
        'CustomerDetails', 'BusinessDetailsCheckout', 'Membership',
        'ShippingAddress', 'AddressBookShipping', 'BillingAddress', 'AddressBookBilling',
    ];

    /**
     * A password field with `new-password`: core says "off" on every password, whatever is set on the field.
     */
    private const NEW_PASSWORD = 'SilverShop/Storefront/Checkout/NewPassword';

    /**
     * A checkout form, where core puts the component in front of each name
     * ("SilverShop-Checkout-Component-ShippingAddress_City").
     */
    public function checkout(Form $form): void
    {
        $pattern = '/(?:^|-)(?:' . implode('|', self::COMPONENTS) . ')_(\w+)$/';
        foreach ($form->Fields()->dataFields() as $field) {
            if (preg_match($pattern, (string) $field->getName(), $match)) {
                $this->mark($field, $match[1]);
            }
        }
    }

    /**
     * A form with plain field names, such as the one for an address in the address book.
     */
    public function plain(Form $form): void
    {
        foreach ($form->Fields()->dataFields() as $field) {
            $this->mark($field, (string) $field->getName());
        }
    }

    private function mark(FormField $field, string $name): void
    {
        if ($field instanceof ConfirmedPasswordField) {
            $field->getPasswordField()->setTemplate(self::NEW_PASSWORD);
            $field->getConfirmPasswordField()->setTemplate(self::NEW_PASSWORD);
        } elseif ($field instanceof PasswordField) {
            $field->setTemplate(self::NEW_PASSWORD);
        } elseif (isset(self::FIELDS[$name]) && !$field->getAttribute('autocomplete')) {
            $field->setAttribute('autocomplete', self::FIELDS[$name]);
        }
    }
}
