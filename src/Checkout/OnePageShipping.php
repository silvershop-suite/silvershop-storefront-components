<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Checkout\Component\AddressBookShipping;
use SilverShop\Checkout\Component\CheckoutComponentNamespaced;
use SilverShop\Checkout\Component\ShippingAddress;
use SilverShop\Forms\CheckoutForm;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Shipping\Checkout\Component\ShippingCheckoutComponent;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\Model\List\ArrayList;

/**
 * The shipping method choice on the one-page form ({@see ShippingMethodComponent}), kept right while the customer
 * types the delivery address in the same form:
 *
 * - Shown: the methods (cards with their price) for the address as the form shows it. A single method is chosen
 *   right away, as the stepped checkout does, so the order summary includes its cost.
 * - Placing the order: the address and method that were sent are saved first (the method only when that address can
 *   get it). When that changes the total the customer saw, the order is refused once on the method's field so they
 *   can check the new total; a method the address can't get is refused there too. Nothing is charged that wasn't
 *   shown.
 * - With script, {@see update()} does the same as soon as the address or method changes, and the page shows the
 *   options and summary for it.
 *
 * Does nothing on a form without the component (silvershop/shipping not installed, the part off, no methods).
 */
class OnePageShipping
{
    use Injectable;

    /**
     * Called for every one-page form. Returns the methods shown (with their rate, when known) for the cards, or null.
     */
    public function prepare(Form $form, ?HTTPRequest $request): ?ArrayList
    {
        if (!$form instanceof CheckoutForm) {
            return null;
        }
        $this->leaveToOther($form);
        $parts = $this->parts($form);
        if ($parts === null) {
            return null;
        }
        [$component, $proxy, $addressProxy] = $parts;
        $component->setAddressComponent($addressProxy ? get_class($addressProxy->Proxy()) : null);

        if ($request && $this->isSubmission($form, $request)) {
            // Saved before the form is checked: a refused form then shows the options and total for what was sent.
            if ($form->getSecurityToken()->checkRequest($request)) {
                $order = $form->getConfig()->getOrder();
                $before = $this->total($order);
                $this->apply($form, $request->postVars());
                if ((int) $order->getField('ShippingMethodID') > 0 && $this->total($order) !== $before) {
                    $component->markTotalChanged();
                }
            }

            // Every enabled method stays a valid value; the component checks the one sent against the address sent.
            return null;
        }

        $controller = $form->getController();
        $link = $controller ? $controller->Link('silvershopdelivery') : '';
        $form->setAttribute('data-silvershop-checkout-delivery', $link);
        $form->setAttribute('data-silvershop-checkout-delivery-method', $proxy->namespaceFieldName($component::FIELD));
        if ($addressProxy) {
            $form->setAttribute('data-silvershop-checkout-delivery-address', $addressProxy->name() . '_');
        }

        return $this->showOptions($form);
    }

    /**
     * For the script: saves the delivery address and method sent, then shows the options for that address with the
     * method sent chosen (when the address can get it). Null when the form has no shipping method choice.
     *
     * @param array<string, mixed> $posted the form's fields, namespaced
     */
    public function update(Form $form, array $posted): ?ArrayList
    {
        if ($this->parts($form) === null) {
            return null;
        }
        $this->apply($form, $posted);
        // A method that wasn't sent isn't chosen.
        $form->loadDataFrom($posted, Form::MERGE_CLEAR_MISSING);

        return $this->showOptions($form);
    }

    /**
     * The shipping method field on the form, or null.
     */
    public function field(Form $form): ?OptionsetField
    {
        $parts = $this->parts($form);
        if ($parts === null) {
            return null;
        }
        $field = $form->Fields()->dataFieldByName($parts[1]->namespaceFieldName($parts[0]::FIELD));

        return $field instanceof OptionsetField ? $field : null;
    }

    /**
     * The options for the address as the form shows it: the method shown stays chosen when that address can get it.
     */
    private function showOptions(Form $form): ?ArrayList
    {
        $field = $this->field($form);
        $parts = $this->parts($form);
        if (!$field || $parts === null || !$form instanceof CheckoutForm) {
            return null;
        }
        [$component, , $addressProxy] = $parts;
        $order = $form->getConfig()->getOrder();
        $data = $addressProxy ? $addressProxy->unnamespaceData($form->getData()) : [];
        $address = $component->addressFrom($order, $data);
        $options = $component->options($order, $address);

        $value = $field->dataValue();
        $chosen = is_numeric($value) && $options->find('ID', (int) $value) ? (int) $value : null;
        $only = $options->count() === 1 ? $options->first() : null;
        if ($chosen === null && $only && $only->getRate() !== null) {
            $chosen = (int) $only->ID;
            // One way to receive the order: chosen right away (as the stepped checkout does), so the summary has it.
            if ($component->choose($order, $chosen)) {
                $order->calculate();
                $order->write();
            }
        }
        $field->setSource($options->map('ID', 'Name')->toArray());
        $field->setValue($chosen);
        $notice = $this->notice($form, $address, $options);
        $field->setDescription($notice === '' ? null : Convert::raw2xml($notice));
        // The order doesn't have the method shown yet: the script saves it, so the summary includes its cost.
        $form->setAttribute(
            'data-silvershop-checkout-delivery-pending',
            $chosen !== null && $chosen !== (int) $order->getField('ShippingMethodID') ? 'true' : null
        );

        return $options;
    }

    /**
     * What to say above the options, as plain text. Another module can add to it on the checkout controller, for
     * example why a method isn't offered for this address (which may not be complete yet):
     * updateSilverShopShippingNotice(string &$notice, Address $address, ArrayList $options).
     */
    private function notice(CheckoutForm $form, Address $address, ArrayList $options): string
    {
        $notice = $options->count() ? '' : _t(
            'SilverShop\\Storefront.CheckoutShippingNone',
            'There is no delivery method for this address. Please check the address.'
        );
        $form->getController()?->extend('updateSilverShopShippingNotice', $notice, $address, $options);

        return trim($notice);
    }

    /**
     * Saves the delivery address and method that were sent on the order, and recalculates it.
     *
     * @param array<string, mixed> $posted
     */
    private function apply(Form $form, array $posted): void
    {
        $parts = $this->parts($form);
        if ($parts === null || !$form instanceof CheckoutForm) {
            return;
        }
        [$component, $proxy, $addressProxy] = $parts;
        $order = $form->getConfig()->getOrder();
        $address = $addressProxy ? $addressProxy->unnamespaceData($posted) : [];
        $component->saveAddress($order, $address);
        $id = $proxy->unnamespaceData($posted)[$component::FIELD] ?? null;
        $component->choose($order, is_numeric($id) ? (int) $id : 0);
        $order->calculate();
        $order->write();
    }

    /**
     * The component, its namespaced wrapper and the delivery address component's wrapper on this form.
     *
     * @return array{0: ShippingMethodComponent, 1: CheckoutComponentNamespaced, 2: ?CheckoutComponentNamespaced}|null
     */
    private function parts(Form $form): ?array
    {
        if (!$form instanceof CheckoutForm) {
            return null;
        }
        $component = null;
        $address = null;
        foreach ($form->getConfig()->getComponents() as $wrapper) {
            if (!$wrapper instanceof CheckoutComponentNamespaced) {
                continue;
            }
            $inner = $wrapper->Proxy();
            $isAddress = $inner instanceof ShippingAddress || $inner instanceof AddressBookShipping;
            if ($inner instanceof ShippingMethodComponent && $component === null) {
                $component = $wrapper;
            } elseif ($isAddress && $address === null) {
                $address = $wrapper;
            }
        }
        if ($component === null) {
            return null;
        }
        /** @var ShippingMethodComponent $inner */
        $inner = $component->Proxy();

        return $inner->isActive() ? [$inner, $component, $address] : null;
    }

    /**
     * A site that put silvershop/shipping's own component on the one-page form keeps it: this one steps aside.
     */
    private function leaveToOther(Form $form): void
    {
        if (!$form instanceof CheckoutForm) {
            return;
        }
        $ours = null;
        $other = false;
        foreach ($form->getConfig()->getComponents() as $wrapper) {
            $inner = $wrapper instanceof CheckoutComponentNamespaced ? $wrapper->Proxy() : $wrapper;
            if ($inner instanceof ShippingMethodComponent) {
                $ours = $wrapper;
            } elseif ($inner instanceof ShippingCheckoutComponent) {
                $other = true;
            }
        }
        if ($ours instanceof CheckoutComponentNamespaced && $other) {
            $name = $ours->namespaceFieldName(ShippingMethodComponent::FIELD);
            $form->getConfig()->getComponents()->remove($ours);
            $form->Fields()->removeByName($name);
            $validator = $form->getValidator();
            if ($validator instanceof RequiredFieldsValidator) {
                $validator->removeRequiredField($name);
            }
        }
    }

    /**
     * The form is being sent with one of its buttons (to place the order).
     */
    private function isSubmission(Form $form, HTTPRequest $request): bool
    {
        if (!$request->isPOST()) {
            return false;
        }
        foreach ($form->Actions()->dataFields() as $action) {
            if ($action instanceof FormAction && $request->postVar('action_' . $action->actionName()) !== null) {
                return true;
            }
        }

        return false;
    }

    private function total(Order $order): string
    {
        return number_format((float) $order->getField('Total'), 2, '.', '');
    }
}
