<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\Session;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\TextField;

/**
 * Errors of a refused checkout form show at their own field, also for a field that another module added after
 * Silverstripe created the form (and divided the errors).
 */
class CheckoutFormErrorsTest extends SapphireTest
{
    protected $usesDatabase = false;

    public function testTheErrorOfAFieldAddedLaterMovesToThatField(): void
    {
        $form = $this->refusedForm(['VATNumber' => 'Not a VAT number']);
        $this->assertSame('Not a VAT number', $form->getMessage(), 'Silverstripe puts it on the form');

        $form->SilverShopCheckoutForm();

        $this->assertSame('', (string) $form->getMessage());
        $field = $form->Fields()->dataFieldByName('VATNumber');
        $this->assertSame('Not a VAT number', $field->getMessage());
        $this->assertSame('true', $field->getAttribute('aria-invalid'));
        $this->assertSame(['Not a VAT number'], $form->SilverShopCheckoutErrors()->column('Message'));
    }

    public function testALinkStaysOnThisPage(): void
    {
        // a bare "#field" goes to the home page on a site with a base tag
        $before = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '//checkout/shippingaddress/?a=1';
        try {
            $link = $this->refusedForm(['City' => 'City is required'])->SilverShopCheckoutErrors()->first()->Link;
        } finally {
            $_SERVER['REQUEST_URI'] = $before;
        }

        $this->assertStringStartsWith('/checkout/shippingaddress/?a=1#', $link);
        $this->assertStringEndsWith('City', $link);
    }

    public function testOtherErrorsStayWhereTheyAre(): void
    {
        $form = $this->refusedForm([
            'City' => 'City is required',
            'VATNumber' => 'Not a VAT number',
            '' => 'The order can not be changed',
        ]);

        $form->SilverShopCheckoutForm();

        $this->assertSame('The order can not be changed', $form->getMessage());
        $this->assertSame('City is required', $form->Fields()->dataFieldByName('City')->getMessage());
        $this->assertSame(
            ['City is required', 'Not a VAT number'],
            $form->SilverShopCheckoutErrors()->column('Message')
        );
    }

    public function testAFormWithoutErrorsHasNone(): void
    {
        $form = $this->refusedForm([]);
        $form->setMessage('Saved', ValidationResult::TYPE_GOOD);

        $form->SilverShopCheckoutForm();

        $this->assertSame('Saved', $form->getMessage());
        $this->assertNull($form->SilverShopCheckoutErrors());
        $this->assertNull($form->Fields()->dataFieldByName('City')->getAttribute('aria-invalid'));
    }

    /**
     * A form as it is built again after a refused submit, with the VAT number field added afterwards.
     *
     * @param array<string, string> $errors field name (empty for the form as a whole) => message
     */
    private function refusedForm(array $errors): Form
    {
        $request = new HTTPRequest('GET', '/');
        $request->setSession(new Session([]));
        $controller = Controller::create();
        $controller->setRequest($request);

        if ($errors) {
            $result = ValidationResult::create();
            foreach ($errors as $name => $message) {
                $name === '' ? $result->addError($message) : $result->addFieldError($name, $message);
            }
            Form::create($controller, 'StepForm', FieldList::create())->setSessionValidationResult($result);
        }

        $form = Form::create($controller, 'StepForm', FieldList::create(TextField::create('City')));
        $form->Fields()->push(TextField::create('VATNumber'));

        return $form;
    }
}
