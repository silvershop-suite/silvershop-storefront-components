<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Variation\Variation;
use SilverStripe\Control\RequestHandler;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;

/**
 * The form of silvershop-suite/courses: like the module's, it takes any date of the course, also one that has been.
 */
class CourseFormStub extends AddProductForm implements TestOnly
{
    protected function getFormFields(RequestHandler $controller): FieldList
    {
        $fields = parent::getFormFields($controller);
        $fields->unshift(OptionsetField::create('SessionID', 'Module title', [1 => 'Module text (join the waitlist)']));

        return $fields;
    }

    public function getBuyable($data = null)
    {
        $dates = Variation::get()->filter('ProductID', $this->getController()->data()->ID);

        return $dates->byID((int) $data['SessionID']);
    }

    protected function getFormValidator()
    {
        return RequiredFieldsValidator::create(['SessionID', 'Quantity']);
    }
}
