<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Shipping\Checkout\Component\ShippingCheckoutComponent;
use SilverShop\Shipping\Model\ShippingMethod;
use SilverShop\Shipping\ShippingEstimator;
use SilverShop\ShopUserInfo;
use SilverStripe\Core\Validation\ValidationException;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Security;
use SilverStripe\SiteConfig\SiteConfig;

// silvershop/shipping is optional. Without it this class must stay undeclared: the config manifest loads every class
// on flush.
if (!class_exists(ShippingCheckoutComponent::class)) {
    return;
}

/**
 * The shipping method choice of silvershop/shipping in core's one-page checkout, while the checkout part is on (added
 * to the one-page form in _config/checkout.yml). Off, it adds nothing and checks nothing.
 *
 * The rates depend on the delivery address, which is typed in the same form. So:
 * - the form offers the methods for the address as the form shows it: the order's address, the address sent with a
 *   refused form, or else the shop's only country ({@see OnePageShipping});
 * - the method sent is checked against the address sent with it, and refused on its field when that address can't
 *   get it;
 * - a method that needs no address (pickup) is always offered.
 */
class ShippingMethodComponent extends ShippingCheckoutComponent
{
    public const FIELD = 'ShippingMethodID';

    /**
     * Address fields that aren't the address itself.
     */
    private const NOT_ADDRESS = ['ID', 'ClassName', 'RecordClassName', 'Created', 'LastEdited', 'MemberID'];

    /**
     * The delivery address component on the same form: its fields are the address to check the method against.
     */
    private ?string $addressComponent = null;

    /**
     * The order's total changed in this request when the chosen method was applied to it.
     */
    private bool $totalChanged = false;

    private ?bool $active = null;

    public function setAddressComponent(?string $class): static
    {
        $this->addressComponent = $class;

        return $this;
    }

    public function dependsOn(): array
    {
        return $this->addressComponent ? [$this->addressComponent] : [];
    }

    /**
     * The customer hasn't seen the total with this method yet: refuse the order once, so they can check it.
     */
    public function markTotalChanged(): static
    {
        $this->totalChanged = true;

        return $this;
    }

    /**
     * Every enabled method, so a method offered for an address the customer typed in the browser passes the field's
     * own check; {@see validateData()} checks it against that address. The page itself shows the methods for the
     * address ({@see OnePageShipping}).
     */
    public function getFormFields(Order $order): FieldList
    {
        $fields = FieldList::create();
        if (!$this->isActive()) {
            return $fields;
        }

        $fields->push(OptionsetField::create(
            self::FIELD,
            _t('SilverShop\\Storefront.CheckoutSectionShipping', 'Delivery method'),
            $this->enabledMethods()->map('ID', 'Name')->toArray()
        ));

        return $fields;
    }

    public function getRequiredFields(Order $order): array
    {
        return $this->isActive() ? [self::FIELD] : [];
    }

    public function validateData(Order $order, array $data): bool
    {
        if (!$this->isActive()) {
            return true;
        }

        $id = $data[self::FIELD] ?? null;
        $message = null;
        if (!is_numeric($id) || (int) $id <= 0) {
            $message = _t('SilverShop\\Storefront.CheckoutShippingChoose', 'Please choose a delivery method.');
        } elseif (!$this->availableMethod($order, (int) $id, $this->addressFrom($order, $data))) {
            $message = _t(
                'SilverShop\\Storefront.CheckoutShippingUnavailable',
                'This delivery method is not available for this address. Please choose one of the options shown.'
            );
        } elseif ($this->totalChanged) {
            $message = _t(
                'SilverShop\\Storefront.CheckoutShippingTotalChanged',
                'Your total has been updated for this delivery method. Please check it and place your order again.'
            );
        }
        if ($message === null) {
            return true;
        }

        $result = ValidationResult::create();
        $result->addFieldError(self::FIELD, $message);
        throw ValidationException::create($result);
    }

    public function getData(Order $order): array
    {
        $id = (int) $order->getField('ShippingMethodID');

        return $this->isActive() && $id > 0 ? [self::FIELD => $id] : [];
    }

    /**
     * Runs after the address components, so the order has the address that was sent.
     */
    public function setData(Order $order, array $data): Order
    {
        if ($this->isActive()) {
            $id = $data[self::FIELD] ?? null;
            $this->choose($order, is_numeric($id) ? (int) $id : 0);
        }

        return $order;
    }

    /**
     * The methods (with their rate) offered for this order sent to this address, cheapest first.
     */
    public function estimates(Order $order, Address $address): ArrayList
    {
        return ShippingEstimator::create($order, $address)->getEstimates();
    }

    /**
     * The methods to show for this address. With a country: those that can deliver there, with their rate. Without
     * one nothing tells yet which methods serve the address, so all of them: those that need the address come
     * without a rate (and are checked once the address is known).
     */
    public function options(Order $order, Address $address): ArrayList
    {
        $estimates = $this->estimates($order, $address);
        if (trim((string) $address->Country) !== '') {
            return $estimates;
        }
        $options = ArrayList::create($estimates->toArray());
        foreach ($this->enabledMethods() as $method) {
            if (!$estimates->find('ID', $method->ID)) {
                $options->push($method);
            }
        }

        return $options;
    }

    public function availableMethod(Order $order, int $id, Address $address): ?ShippingMethod
    {
        $method = $id > 0 ? $this->estimates($order, $address)->find('ID', $id) : null;

        return $method instanceof ShippingMethod ? $method : null;
    }

    /**
     * Gives the order this method when its address can get it; otherwise the order has no method (and the order
     * summary shows the shipping as not known yet). True when the method was set.
     */
    public function choose(Order $order, int $id): bool
    {
        $method = $this->availableMethod($order, $id, $this->orderAddress($order));
        if ($method && $order->hasMethod('setShippingMethod')) {
            try {
                // silvershop/shipping 3.2.2+ returns false when the method can't ship there; older versions throw
                // without an address for a method that needs one.
                if ($order->setShippingMethod($method) !== false) {
                    return true;
                }
            } catch (\Exception) {
                // falls through: no method
            }
        }
        if ((int) $order->getField('ShippingMethodID') > 0) {
            $order->setField('ShippingMethodID', 0);
            $order->setField('ShippingTotal', 0);
            $order->write();
        }

        return false;
    }

    /**
     * The address to offer and check methods for, from the delivery address fields that were sent or shown: an
     * address from the customer's address book, the fields typed, else the order's own address. Without a country:
     * the shop's only country, or the customer's known location.
     *
     * @param array<string, mixed> $data unnamespaced
     */
    public function addressFrom(Order $order, array $data): Address
    {
        $existing = $this->bookAddress($data);
        if ($existing) {
            return $existing;
        }
        $fields = $this->addressFields($data);
        if (!array_filter($fields, static fn (mixed $value): bool => $value !== '' && $value !== null)) {
            $saved = $this->orderAddress($order);
            if ($saved->exists()) {
                return $saved;
            }
        }

        $address = Address::create();
        $address->update($fields);
        if (!$address->Country) {
            $address->Country = (string) $this->defaultCountry();
        }

        return $address;
    }

    /**
     * Saves the delivery address that was sent on the order (so the order summary can price the method), the way
     * core does on placing the order: a changed address becomes a new one, and only a complete one is saved. Nothing
     * is added to the customer's address book; that happens when the order is placed. A billing address that was the
     * same stays the same.
     *
     * @param array<string, mixed> $data unnamespaced
     */
    public function saveAddress(Order $order, array $data): void
    {
        $address = $this->bookAddress($data);
        if (!$address) {
            $fields = $this->addressFields($data);
            if (!array_filter($fields, static fn (mixed $value): bool => $value !== '' && $value !== null)) {
                return;
            }
            $current = $order->getComponent('ShippingAddress');
            $values = array_merge($current->exists() ? $this->addressFields($current->toMap()) : [], $fields);
            $single = $this->singleCountry();
            if ($single) {
                $values['Country'] = $single;
            }
            if ($current->exists() && $values == $this->addressFields($current->toMap())) {
                return;
            }
            $address = Address::create();
            $address->update($values);
            if (!$address->validate()->isValid()) {
                // Not complete yet: saved once it is. Core checks it again when the order is placed.
                return;
            }
            $address->write();
        }
        if ((int) $order->getField('ShippingAddressID') === (int) $address->ID) {
            return;
        }

        $billing = (int) $order->getField('BillingAddressID');
        if ($billing === 0 || $billing === (int) $order->getField('ShippingAddressID')) {
            $order->setField('BillingAddressID', $address->ID);
        }
        $order->setField('ShippingAddressID', $address->ID);
        $order->write();
        $order->extend('onSetShippingAddress', $address);
    }

    /**
     * On while the checkout part is on and the shop has shipping methods.
     */
    public function isActive(): bool
    {
        return $this->active ??= CheckoutPart::isEnabled() && $this->enabledMethods()->exists();
    }

    private function enabledMethods(): DataList
    {
        return ShippingMethod::get()->filter('Enabled', 1);
    }

    private function orderAddress(Order $order): Address
    {
        $address = $order->getShippingAddress();

        return $address instanceof Address ? $address : Address::create();
    }

    /**
     * An address from the logged-in customer's address book, chosen on the form.
     *
     * @param array<string, mixed> $data
     */
    private function bookAddress(array $data): ?Address
    {
        $id = $data['ShippingAddressID'] ?? null;
        $member = Security::getCurrentUser();
        if (!is_numeric($id) || (int) $id <= 0 || !$member || !$member->hasMethod('AddressBook')) {
            return null;
        }
        $address = $member->AddressBook()->byID((int) $id);

        return $address instanceof Address ? $address : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function addressFields(array $data): array
    {
        $fields = [];
        foreach (array_keys(DataObject::getSchema()->databaseFields(Address::class)) as $name) {
            $value = $data[$name] ?? null;
            $wanted = array_key_exists($name, $data) && (is_scalar($value) || $value === null);
            if ($wanted && !in_array($name, self::NOT_ADDRESS, true) && !str_ends_with($name, 'ID')) {
                $fields[$name] = $value;
            }
        }

        return $fields;
    }

    private function defaultCountry(): ?string
    {
        return $this->singleCountry() ?? (ShopUserInfo::singleton()->getLocation()['Country'] ?? null);
    }

    private function singleCountry(): ?string
    {
        $config = SiteConfig::current_site_config();

        return $config->hasExtension(ShopConfigExtension::class) ? $config->getSingleCountry() : null;
    }
}
