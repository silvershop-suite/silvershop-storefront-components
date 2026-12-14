<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Form;

use SilverStripe\Forms\HiddenField;
use SilverStripe\ORM\DataObjectInterface;

/**
 * A hidden field that the form needs, but that is never saved into the record.
 */
class UnsavedHiddenField extends HiddenField
{
    public function saveInto(DataObjectInterface $record): void
    {
    }
}
