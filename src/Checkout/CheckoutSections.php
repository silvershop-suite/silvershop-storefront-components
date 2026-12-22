<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Checkout\Component\CheckoutComponentNamespaced;
use SilverShop\Forms\CheckoutComponentValidator;
use SilverShop\Forms\CheckoutForm;
use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Order\OrderDelivery;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;

/**
 * Core's one-page checkout form in sections (contact, delivery address, billing address, payment, ...), with
 * "billing address same as delivery" handled on the server ({@see SameBillingValidator}) and the account as a choice
 * ({@see AccountChoice}). A field from a component it doesn't know lands in "Additional details", so nothing is ever
 * dropped.
 */
class CheckoutSections
{
    use Injectable;

    private const ORDER = [
        'contact', 'account', 'delivery', 'shipping', 'billing', 'payment', 'gift', 'notes', 'extra',
    ];

    /**
     * A checkout component's short class name => its section.
     */
    private const COMPONENT_SECTION = [
        'CustomerDetails' => 'contact',
        'BusinessDetailsCheckout' => 'contact',
        'VatNumberCheckout' => 'contact',
        // silvershop-suite/abandoned-cart: the tick box for the reminder emails, under the email address
        'CartReminderCheckoutComponent' => 'contact',
        // silvershop-suite/courses: who attends each seat, with the contact details
        'CourseAttendeesCheckoutComponent' => 'contact',
        'Membership' => 'account',
        'ShippingAddress' => 'delivery',
        'AddressBookShipping' => 'delivery',
        'ShippingCheckoutComponent' => 'shipping',
        'ShippingMethodComponent' => 'shipping',
        'DeliveryScheduleCheckoutComponent' => 'shipping',
        // silvershop-suite/shipping-myparcel: the carrier's delivery options (home, evening, a parcel point)
        'MyParcelDeliveryOptions' => 'shipping',
        'BillingAddress' => 'billing',
        'AddressBookBilling' => 'billing',
        'Payment' => 'payment',
        'OnsitePayment' => 'payment',
        'GiftOptionsCheckoutComponent' => 'gift',
        'Notes' => 'notes',
    ];

    /**
     * The sections that go with nothing to deliver: the one address asked is then the billing address.
     */
    private const DELIVERY_SECTIONS = ['shipping', 'billing'];

    /**
     * Components whose fields come first in their section.
     */
    private const METHOD_FIRST = ['ShippingCheckoutComponent', 'ShippingMethodComponent'];

    /**
     * Components whose fields come right after those, before the rest of the section (a delivery date picker).
     */
    private const AFTER_METHOD = ['MyParcelDeliveryOptions'];

    /**
     * True for a form whose order has nothing to deliver ({@see OrderDelivery}).
     */
    private bool $isWithoutDelivery = false;

    public function apply(Form $form): void
    {
        $this->isWithoutDelivery = $form instanceof CheckoutForm
            && !OrderDelivery::singleton()->isNeeded($form->getConfig()->getOrder());
        $this->companyOnce($form);
        $fields = $form->Fields();
        $buckets = array_fill_keys(self::ORDER, []);
        $leads = array_fill_keys(self::ORDER, []);
        $end = [];
        foreach ($fields as $field) {
            $component = $this->component($field);
            if ($component === 'Terms' || $component === null) {
                $end[] = $field;
                continue;
            }
            $section = self::COMPONENT_SECTION[$component] ?? 'extra';
            if (in_array($component, self::METHOD_FIRST, true)) {
                // The shipping method comes before what depends on it (a delivery date picker).
                array_unshift($leads[$section], $field);
            } elseif (in_array($component, self::AFTER_METHOD, true)) {
                $leads[$section][] = $field;
            } else {
                $buckets[$section][] = $field;
            }
        }
        foreach ($leads as $section => $lead) {
            $buckets[$section] = [...$lead, ...$buckets[$section]];
        }
        if (!array_filter($buckets)) {
            return;
        }

        $sameBilling = !empty($buckets['billing']) && !empty($buckets['delivery']) && $this->hasPlainBilling($form);
        if (!empty($buckets['account'])) {
            $sent = $this->sentData($form);
            $buckets['account'] = AccountChoice::singleton()
                ->fields($form, $buckets['account'], !empty($sent[AccountChoice::FIELD]));
        }
        $hasChoice = in_array(
            AccountChoice::FIELD,
            array_map(static fn (FormField $field): string => (string) $field->getName(), $buckets['account']),
            true
        );
        $grouped = FieldList::create();
        foreach (self::ORDER as $section) {
            if (empty($buckets[$section])) {
                continue;
            }
            if ($section === 'billing' && $sameBilling) {
                $grouped->push($this->sameBillingField($form));
                foreach ($buckets['billing'] as $field) {
                    $this->optional($field);
                }
            }
            $grouped->push(
                CompositeField::create(FieldList::create($buckets[$section]))
                    ->setName('CheckoutSection_' . $section)
                    ->setTag('fieldset')
                    ->setLegend($this->title($section))
                    ->addExtraClass('silvershop-checkout-section silvershop-checkout-section--' . $section)
            );
        }
        foreach ($end as $field) {
            $grouped->push($field);
        }
        $form->setFields($grouped);

        if (($sameBilling || $hasChoice) && $form instanceof CheckoutForm) {
            $form->setValidator(SameBillingValidator::create($form->getConfig()));
        }
    }

    /**
     * Takes what is about the delivery out of a form whose order has nothing to deliver: the method, a date, the
     * carrier's options and the second address. Out of core's config as well, so it isn't checked or saved either.
     * Before anything else looks at the form.
     */
    public function leaveOutDelivery(Form $form): void
    {
        if (!$form instanceof CheckoutForm) {
            return;
        }
        $config = $form->getConfig();
        if (OrderDelivery::singleton()->isNeeded($config->getOrder())) {
            return;
        }
        $isAboutDelivery = static fn (?string $component): bool => in_array(
            self::COMPONENT_SECTION[$component ?? ''] ?? '',
            self::DELIVERY_SECTIONS,
            true
        );
        $components = $config->getComponents();
        foreach ($components->toArray() as $component) {
            $proxied = $component instanceof CheckoutComponentNamespaced ? $component->Proxy() : $component;
            if ($isAboutDelivery(ClassInfo::shortName($proxied))) {
                $components->remove($component);
            }
        }
        $fields = $form->Fields();
        foreach ($fields->toArray() as $field) {
            if ($isAboutDelivery($this->component($field))) {
                $fields->remove($field);
            }
        }
        $form->setValidator(CheckoutComponentValidator::create($config));
    }

    private function title(string $section): string
    {
        return match ($section) {
            'contact' => _t('SilverShop\\Storefront.CheckoutSectionContact', 'Contact details'),
            'account' => AccountChoice::singleton()->isChoice()
                ? _t('SilverShop\\Storefront.CheckoutSectionAccountOptional', 'Account (optional)')
                : _t('SilverShop\\Storefront.CheckoutSectionAccount', 'Create an account'),
            'delivery' => $this->isWithoutDelivery
                ? _t('SilverShop\\Storefront.CheckoutSectionBilling', 'Billing address')
                : _t('SilverShop\\Storefront.CheckoutSectionDelivery', 'Delivery address'),
            'shipping' => _t('SilverShop\\Storefront.CheckoutGroupDelivery', 'Delivery'),
            'billing' => _t('SilverShop\\Storefront.CheckoutSectionBilling', 'Billing address'),
            'payment' => _t('SilverShop\\Storefront.CheckoutSectionPayment', 'Payment'),
            'gift' => _t('SilverShop\\Storefront.CheckoutSectionGift', 'Gift'),
            'notes' => _t('SilverShop\\Storefront.CheckoutSectionNotes', 'Order notes'),
            default => _t('SilverShop\\Storefront.CheckoutSectionExtra', 'Additional details'),
        };
    }

    /**
     * With the "ordering as a business" block of silvershop-suite/vat-compliance the company name is asked there
     * (the module writes it onto the addresses), so the address forms don't ask for it a second time.
     */
    private function companyOnce(Form $form): void
    {
        $business = false;
        $companies = [];
        foreach ($form->Fields()->dataFields() as $field) {
            $name = (string) $field->getName();
            if (str_ends_with($name, '_IsBusiness')) {
                $business = true;
            } elseif (str_ends_with($name, '_Company') && str_contains($name, 'Address')) {
                $companies[] = $name;
            }
        }
        if (!$business) {
            return;
        }
        foreach ($companies as $name) {
            $form->Fields()->removeByName($name);
        }
    }

    private function sameBillingField(Form $form): CheckboxField
    {
        $order = $form instanceof CheckoutForm ? $form->getConfig()->getOrder() : null;
        $different = $order instanceof Order && $order->BillingAddressID
            && (int) $order->BillingAddressID !== (int) $order->ShippingAddressID;
        // A refused form shows the choice the customer sent, not the order's.
        $sent = $this->sentData($form);
        if ($sent !== null) {
            $different = empty($sent[SameBillingValidator::FIELD]);
        }

        return CheckboxField::create(
            SameBillingValidator::FIELD,
            _t('SilverShop\\Storefront.CheckoutBillingSame', 'My billing address is the same as the delivery address')
        )->setValue(!$different)->addExtraClass('silvershop-checkout-same-billing');
    }

    /**
     * What the customer sent with a refused form (kept in the session to fill the form again), or null.
     *
     * @return array<string, mixed>|null
     */
    private function sentData(Form $form): ?array
    {
        if (!$form->getController()) {
            return null;
        }
        try {
            $data = $form->getSessionData();
        } catch (\BadMethodCallException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /**
     * Not required in the browser: with "same as delivery" the server fills it in. The server still checks it when
     * the customer gives a different billing address.
     */
    private function optional(FormField $field): void
    {
        foreach ($field instanceof CompositeField ? $field->getChildren()->dataFields() : [$field] as $child) {
            $child->setAttribute('required', false);
            $child->setAttribute('aria-required', false);
        }
    }

    private function hasPlainBilling(Form $form): bool
    {
        foreach ($form->Fields()->dataFields() as $field) {
            if (str_starts_with((string) $field->getName(), SameBillingValidator::BILLING)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The checkout component a field belongs to, as the short class name in its namespaced field name
     * ("SilverShop-Checkout-Component-CustomerDetails_Email" => "CustomerDetails"). Address widgets wrap their
     * fields in a composite, so that one is read from its first field.
     */
    private function component(FormField $field): ?string
    {
        $names = [(string) $field->getName()];
        if ($field instanceof CompositeField) {
            foreach ($field->getChildren()->dataFields() as $child) {
                $names[] = (string) $child->getName();
            }
        }
        foreach ($names as $name) {
            $position = strrpos($name, '_');
            if ($position === false) {
                continue;
            }
            $namespace = substr($name, 0, $position);
            if (str_starts_with($namespace, 'SilverShop-') && str_contains($namespace, '-')) {
                $segments = explode('-', $namespace);

                return (string) end($segments);
            }
        }

        return null;
    }
}
