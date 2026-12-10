<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverShop\Forms\AddProductForm;
use SilverStripe\Control\RequestHandler;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\CheckboxSetField;
use SilverStripe\Forms\FieldList;

/**
 * The form of silvershop-suite/product-bundles: checkboxes for everything, and a redirect when the choice is wrong.
 */
class BundleFormStub extends AddProductForm implements TestOnly
{
    /**
     * @var array<string, mixed> what was sent the last time something was added
     */
    public static array $sent = [];

    protected function getFormFields(RequestHandler $controller): FieldList
    {
        $fields = parent::getFormFields($controller);
        $fields->push(CheckboxSetField::create('BundleExtras', 'Extras', [1 => 'Module text']));
        foreach (BundleStub::$groups as $group) {
            $fields->push(CheckboxSetField::create('BundleGroup_' . $group->ID, 'Module title', [1 => 'Module text']));
        }

        return $fields;
    }

    public function addtocart(array $data, $form)
    {
        self::$sent = $data;

        return parent::addtocart($data, $form);
    }
}
