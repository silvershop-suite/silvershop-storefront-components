<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Forms\CheckoutComponentValidator;

/**
 * The one-page checkout's validator: when the customer keeps "billing address same as delivery", the delivery
 * address is copied into the billing fields on the server before anything is checked or saved. Without script the
 * customer doesn't have to type the address twice. The account section only counts with its box ticked
 * ({@see AccountChoice}).
 */
class SameBillingValidator extends CheckoutComponentValidator
{
    public const FIELD = 'BillingSameAsShipping';

    public const SHIPPING = 'SilverShop-Checkout-Component-ShippingAddress_';

    public const BILLING = 'SilverShop-Checkout-Component-BillingAddress_';

    public function php($data): bool
    {
        [$data, $accountError] = AccountChoice::singleton()->filter($this->form, (array) $data);
        if (!empty($data[self::FIELD])) {
            foreach ($data as $name => $value) {
                if (!str_starts_with((string) $name, self::SHIPPING)) {
                    continue;
                }
                $billing = self::BILLING . substr((string) $name, strlen(self::SHIPPING));
                $data[$billing] = $value;
                // The order is saved from the form's fields, so they get the copy too.
                $this->form->Fields()->dataFieldByName($billing)?->setValue($value);
            }
        }

        $valid = parent::php($data);
        if ($accountError !== null) {
            $this->validationError(AccountChoice::singleton()->passwordFieldName(), $accountError, 'bad');
            if ($valid) {
                // as core does for a refused checkout form
                $this->form->sessionMessage(_t(
                    'SilverShop\\Forms\\CheckoutComponentValidator.InvalidDataMessage',
                    'There are problems with the data you entered. See below:'
                ), 'bad');
            }
            $valid = false;
        }

        return $valid;
    }
}
