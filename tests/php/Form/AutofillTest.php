<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Form;

use SilverShop\StorefrontComponents\Form\Autofill;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\TextField;

/**
 * Which fields get an autocomplete token, and which are left alone.
 */
class AutofillTest extends SapphireTest
{
    protected $usesDatabase = false;

    public function testASeparateHouseNumberHasNoTokenAndNothingSaysShippingOrBilling(): void
    {
        $tokens = $this->tokens([
            'SilverShop-Checkout-Component-ShippingAddress_Address',
            'SilverShop-Checkout-Component-ShippingAddress_HouseNumber',
            'SilverShop-Checkout-Component-AddressBookBilling_Address',
        ]);

        $this->assertSame(['address-line1', null, 'address-line1'], $tokens);
    }

    public function testSomebodyElsesDetailsAreLeftAlone(): void
    {
        $this->assertSame([null, null, 'organization'], $this->tokens([
            'SilverShop-Courses-Checkout-CourseAttendeesCheckoutComponent_FirstName',
            'SilverShop-Checkout-Component-Notes_Address',
            'SilverShop-VatCompliance-Checkout-BusinessDetailsCheckout_Company',
        ]));
    }

    public function testAFieldThatAlreadySaysSomethingKeepsIt(): void
    {
        $field = TextField::create('SilverShop-Checkout-Component-ShippingAddress_City');
        $field->setAttribute('autocomplete', 'off');
        Autofill::singleton()->checkout(Form::create(null, 'Form', FieldList::create($field), FieldList::create()));

        $this->assertSame('off', $field->getAttribute('autocomplete'));
    }

    /**
     * @param list<string> $names
     * @return list<?string>
     */
    private function tokens(array $names): array
    {
        $fields = array_map(static fn (string $name): TextField => TextField::create($name), $names);
        Autofill::singleton()->checkout(Form::create(null, 'Form', FieldList::create($fields), FieldList::create()));

        return array_map(static fn (TextField $field): ?string => $field->getAttribute('autocomplete'), $fields);
    }
}
