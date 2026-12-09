<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The checkout form's list of errors at the top: one row per field that was refused, with its ID to link to.
 *
 * @extends Extension<Form&static>
 */
class CheckoutFormExtension extends Extension
{
    public function SilverShopCheckoutErrors(): ?ArrayList
    {
        $errors = ArrayList::create();
        foreach ($this->getOwner()->Fields()->dataFields() as $field) {
            $message = trim(strip_tags((string) $field->getMessage()));
            if ($message === '' || $field->getMessageType() === 'good') {
                continue;
            }
            $errors->push(ArrayData::create(['ID' => $field->ID(), 'Message' => $message]));
        }

        return $errors->count() ? $errors : null;
    }
}
