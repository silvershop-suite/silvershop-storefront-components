<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\TextField;

/**
 * Stands in for silvershop-suite/personalisation on core's product forms: a required field on products whose SKU
 * starts with "engraved", added after the form is made.
 */
class EngravingStub extends Extension implements TestOnly
{
    protected function updateAddProductForm(): void
    {
        $form = $this->getOwner();
        if (str_starts_with((string) $form->getController()->data()->InternalItemID, 'engraved')) {
            $field = TextField::create('Engraving', 'Name')->setDescription('At most 12 letters')->setMaxLength(12);
            $form->Fields()->push($field);
            $form->getValidator()->addRequiredField('Engraving');
        }
    }
}
