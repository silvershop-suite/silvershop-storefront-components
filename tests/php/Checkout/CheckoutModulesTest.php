<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\Page\CheckoutPageController;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Checkout\CheckoutSections;
use SilverShop\StorefrontComponents\Tests\Checkout\Stub\ShippingEstimatesStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\HiddenField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;

/**
 * The checkout part with other suite modules, by their field names and hooks (no module installed): shipping methods
 * as cards, the delivery date picker as chips, and the one-page sections for delivery time, gift, business and the
 * reminder box of silvershop-suite/abandoned-cart.
 */
class CheckoutModulesTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $required_extensions = [
        Order::class => [ShippingEstimatesStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Config::modify()->set(CheckoutPart::class, 'enabled', true);
    }

    public function testShippingMethodsBecomeCardsWithNameAndPrice(): void
    {
        $order = Order::create();
        $order->write();
        ShoppingCart::singleton()->setCurrent($order);

        $form = $this->form(OptionsetField::create('ShippingMethodID', 'Shipping Options', [
            1 => '€0.00 - Collect in store',
            2 => '€4.95 - Post - 1 to 2 working days',
        ], 1));
        CheckoutPageController::create()->extend('updateShippingMethodForm', $form);

        $html = (string) $form->Fields()->dataFieldByName('ShippingMethodID')->FieldHolder();
        $this->assertStringContainsString('<legend class="silvershop-checkout-options__legend">Delivery method', $html);
        $this->assertStringContainsString('<span class="silvershop-checkout-option__name">Post</span>', $html);
        $this->assertMatchesRegularExpression('/__price">[^<]*4[.,]95</', $html);
        $this->assertStringContainsString('<span class="silvershop-checkout-option__price">Free</span>', $html);
        $this->assertStringContainsString('__description">1 to 2 working days</span>', $html);
        $this->assertStringNotContainsString('€4.95 - Post', $html);
    }

    public function testTheDatePickerBecomesChips(): void
    {
        $form = $this->form(OptionsetField::create('DeliveryScheduleSlot', 'Choose a time', [
            'asap' => 'As soon as possible',
            '3|2026-12-10' => 'Thu 10 Dec · 09:00–12:00',
        ]));
        CheckoutPageController::create()->extend('updateShippingMethodForm', $form);

        $html = (string) $form->Fields()->dataFieldByName('DeliveryScheduleSlot')->FieldHolder();
        $this->assertStringContainsString('<fieldset class="silvershop-checkout-options"', $html);
        $this->assertStringContainsString('<legend class="silvershop-checkout-options__legend">Choose a time', $html);
        $this->assertMatchesRegularExpression('/<ul[^>]*class="[^"]*silvershop-checkout-chips/', $html);
    }

    public function testOnePageSectionsForDeliveryTimeGiftAndBusiness(): void
    {
        $form = $this->form(
            TextField::create('SilverShop-Checkout-Component-CustomerDetails_Email', 'Email'),
            CheckboxField::create('SilverShop-VatCompliance-Checkout-BusinessDetailsCheckout_IsBusiness', 'Business'),
            CompositeField::create(
                TextField::create('SilverShop-Checkout-Component-ShippingAddress_Company', 'Company'),
                TextField::create('SilverShop-Checkout-Component-ShippingAddress_Address', 'Street')
            ),
            OptionsetField::create(
                'SilverShop-DeliveryScheduling-Checkout-DeliveryScheduleCheckoutComponent_DeliveryScheduleSlot',
                'Time',
                ['asap' => 'As soon as possible']
            ),
            CheckboxField::create('SilverShop-GiftWrap-Checkout-GiftOptionsCheckoutComponent_IsGift', 'Gift'),
            TextareaField::create('SilverShop-Checkout-Component-Notes_Notes', 'Notes')
        );
        CheckoutSections::singleton()->apply($form);

        $sections = [];
        foreach ($form->Fields() as $field) {
            $sections[] = $field->getName();
        }
        $this->assertSame([
            'CheckoutSection_contact',
            'CheckoutSection_delivery',
            'CheckoutSection_shipping',
            'CheckoutSection_gift',
            'CheckoutSection_notes',
        ], $sections);

        $shipping = $form->Fields()->fieldByName('CheckoutSection_shipping');
        $this->assertSame('Delivery', $shipping->getLegend());
        $this->assertNotNull($shipping->getChildren()->dataFieldByName(
            'SilverShop-DeliveryScheduling-Checkout-DeliveryScheduleCheckoutComponent_DeliveryScheduleSlot'
        ));
        $this->assertSame('Gift', $form->Fields()->fieldByName('CheckoutSection_gift')->getLegend());
        $this->assertNull(
            $form->Fields()->dataFieldByName('SilverShop-Checkout-Component-ShippingAddress_Company'),
            'with the business block the company name is asked once'
        );
        $this->assertNotNull($form->Fields()->dataFieldByName('SilverShop-Checkout-Component-ShippingAddress_Address'));
    }

    public function testTheCarriersDeliveryOptionsComeRightUnderTheMethod(): void
    {
        $myParcel = 'SilverShop-ShippingMyParcel-Checkout-MyParcelDeliveryOptions_';
        $form = $this->form(
            TextField::create('SilverShop-Checkout-Component-CustomerDetails_Email', 'Email'),
            OptionsetField::create(
                'SilverShop-DeliveryScheduling-Checkout-DeliveryScheduleCheckoutComponent_DeliveryScheduleSlot',
                'Time',
                ['asap' => 'As soon as possible']
            ),
            LiteralField::create($myParcel . 'MyParcelDeliveryOptionsMount', '<div id="myparcel"></div>'),
            HiddenField::create($myParcel . 'MyParcelDeliveryOptions'),
            OptionsetField::create(
                'SilverShop-StorefrontComponents-Checkout-ShippingMethodComponent_ShippingMethodID',
                'Shipping',
                [1 => 'Post']
            )
        );
        CheckoutSections::singleton()->apply($form);

        $this->assertNull($form->Fields()->fieldByName('CheckoutSection_extra'), 'not under "Additional details"');
        $names = [];
        foreach ($form->Fields()->fieldByName('CheckoutSection_shipping')->getChildren() as $field) {
            $names[] = $field->getName();
        }
        $this->assertSame([
            'SilverShop-StorefrontComponents-Checkout-ShippingMethodComponent_ShippingMethodID',
            $myParcel . 'MyParcelDeliveryOptionsMount',
            $myParcel . 'MyParcelDeliveryOptions',
            'SilverShop-DeliveryScheduling-Checkout-DeliveryScheduleCheckoutComponent_DeliveryScheduleSlot',
        ], $names);
    }

    public function testTheReminderBoxIsAskedWithTheContactDetails(): void
    {
        $form = $this->form(
            TextField::create('SilverShop-Checkout-Component-CustomerDetails_Email', 'Email'),
            CompositeField::create(
                TextField::create('SilverShop-Checkout-Component-ShippingAddress_Address', 'Street')
            ),
            TextareaField::create('SilverShop-Checkout-Component-Notes_Notes', 'Notes'),
            CheckboxField::create(
                'SilverShop-AbandonedCart-Checkout-CartReminderCheckoutComponent_CartReminder',
                'Send me a reminder'
            )
        );
        CheckoutSections::singleton()->apply($form);

        $contact = $form->Fields()->fieldByName('CheckoutSection_contact')->getChildren()->toArray();
        $this->assertSame([
            'SilverShop-Checkout-Component-CustomerDetails_Email',
            'SilverShop-AbandonedCart-Checkout-CartReminderCheckoutComponent_CartReminder',
        ], array_map(static fn (FormField $field): string => (string) $field->getName(), $contact));
        $this->assertNull($form->Fields()->fieldByName('CheckoutSection_extra'), 'not in "Additional details"');
    }

    public function testWithoutTheBusinessBlockTheAddressKeepsItsCompany(): void
    {
        $form = $this->form(
            TextField::create('SilverShop-Checkout-Component-CustomerDetails_Email', 'Email'),
            CompositeField::create(
                TextField::create('SilverShop-Checkout-Component-ShippingAddress_Company', 'Company')
            )
        );
        CheckoutSections::singleton()->apply($form);

        $this->assertNotNull($form->Fields()->dataFieldByName('SilverShop-Checkout-Component-ShippingAddress_Company'));
    }

    private function form(FormField ...$fields): Form
    {
        return Form::create(null, 'TestForm', FieldList::create($fields), FieldList::create())->disableSecurityToken();
    }
}
