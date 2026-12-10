<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Forms\AddProductForm;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverStripe\Core\Extension;

/**
 * Gives a product sold by measure its own form. Not one with another kind of choice: a size of a fabric is sold per
 * whole metre.
 *
 * @extends Extension<Product&static>
 */
class ProductMeasureExtension extends Extension
{
    /**
     * Forms with nothing to choose. The second is core's one under another name: its fields come with any form.
     */
    private const PLAIN_FORMS = [
        AddProductForm::class,
        'SilverShop\Personalisation\Form\PersonalisationAddProductForm',
    ];

    protected function updateFormClass(string &$formClass): void
    {
        if (
            ProductPart::isEnabled()
            && in_array($formClass, self::PLAIN_FORMS, true)
            && Measure::of($this->getOwner())
        ) {
            $formClass = ProductMeasureForm::class;
        }
    }
}
