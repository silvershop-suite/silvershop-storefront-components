<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\Checkout;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPageController;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\View\Requirements;

/**
 * The checkout part on core's checkout page: progress, step heading, back link, review before paying, a notice after
 * an unfinished payment, the final button's text and option lists as cards. Does nothing while the part is off.
 *
 * @extends Extension<CheckoutPageController&static>
 */
class CheckoutPageControllerExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * Payment states that mean "not finished, nothing charged" do not include these.
     */
    private const PAYMENT_IN_PROGRESS = [
        'Created',
        'PendingAuthorization',
        'Authorized',
        'PendingPurchase',
        'PendingCapture',
        'Captured',
    ];

    protected function onAfterInit(): void
    {
        if (!CheckoutPart::isEnabled()) {
            return;
        }
        if (CheckoutPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/checkout/client/checkout.css');
        }
        if (CheckoutPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/checkout/client/checkout.js', ['type' => 'module']);
        }
    }

    /**
     * The progress bar: one item per group with Title, Link (finished groups only) and State (done, current, next).
     * Null for the one-page checkout.
     */
    public function SilverShopCheckoutProgress(): ?ArrayList
    {
        $current = $this->currentGroup();
        if ($current === null) {
            return null;
        }

        $steps = CheckoutSteps::singleton();
        $list = ArrayList::create();
        $passed = false;
        foreach ($steps->groups() as $group => $groupSteps) {
            $state = $group === $current ? 'current' : ($passed ? 'next' : 'done');
            $passed = $passed || $group === $current;
            $list->push(ArrayData::create([
                'Title' => $steps->title($group),
                'Link' => $state === 'done' ? $this->getOwner()->Link($groupSteps[0]) : '',
                'State' => $state,
            ]));
        }

        return $list;
    }

    /**
     * Number, Count, Title and Intro of the current group, for the step heading. Null for the one-page checkout.
     */
    public function SilverShopCheckoutStep(): ?ArrayData
    {
        $current = $this->currentGroup();
        if ($current === null) {
            return null;
        }
        $steps = CheckoutSteps::singleton();
        $keys = array_keys($steps->groups());

        return ArrayData::create([
            'Number' => (int) array_search($current, $keys, true) + 1,
            'Count' => count($keys),
            'Title' => $steps->title($current),
            'Intro' => $steps->intro($current),
        ]);
    }

    /**
     * Back from the current step: the previous group, or the cart from the first one.
     */
    public function SilverShopCheckoutBackLink(): string
    {
        $previous = $this->previousGroup();
        if ($previous === null) {
            return (string) CartPage::find_link();
        }

        return (string) $this->getOwner()->Link(CheckoutSteps::singleton()->groups()[$previous][0]);
    }

    public function SilverShopCheckoutBackLabel(): string
    {
        $previous = $this->previousGroup();
        if ($previous === null) {
            return _t('SilverShop\\Storefront.CheckoutBackToCart', 'Back to cart');
        }

        return _t(
            'SilverShop\\Storefront.CheckoutBackTo',
            'Back to {step}',
            ['step' => CheckoutSteps::singleton()->title($previous)]
        );
    }

    /**
     * "Check your order" on the last step: Label, Value (HTML) and Link (to change it) per row.
     */
    public function SilverShopCheckoutReview(): ?ArrayList
    {
        $order = ShoppingCart::curr();
        $owner = $this->getOwner();
        if (!$order instanceof Order || !$owner->hasMethod('IsCurrentStep') || !$owner->IsCurrentStep('summary')) {
            return null;
        }

        $rows = ArrayList::create();
        $contact = array_filter([trim($order->FirstName . ' ' . $order->Surname), (string) $order->Email]);
        if ($contact) {
            $label = _t('SilverShop\\Storefront.CheckoutReviewContact', 'Contact');
            $rows->push($this->row($label, $contact, 'contactdetails'));
        }

        $shipping = $order->ShippingAddress();
        if ($shipping->exists()) {
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewDelivery', 'Delivery address'),
                $this->addressLines($shipping),
                'shippingaddress'
            ));
        }
        $billing = $order->BillingAddress();
        if ($billing->exists()) {
            $lines = (int) $order->BillingAddressID === (int) $order->ShippingAddressID
                ? [_t('SilverShop\\Storefront.CheckoutReviewSameAddress', 'Same as the delivery address')]
                : $this->addressLines($billing);
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewBilling', 'Billing address'),
                $lines,
                'billingaddress'
            ));
        }

        $method = $order->hasMethod('ShippingMethod') ? $order->ShippingMethod() : null;
        if ($method && $method->exists()) {
            // The chosen date and time (silvershop-suite/delivery-scheduling) goes with the method.
            $window = $order->hasMethod('SelectedWindowSummary') ? trim((string) $order->SelectedWindowSummary()) : '';
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewShipping', 'Delivery'),
                array_values(array_filter([(string) $method->Name, $window])),
                'shippingmethod'
            ));
        }

        if (count(GatewayInfo::getSupportedGateways()) > 1) {
            $gateway = (string) Checkout::get($order)->getSelectedPaymentMethod(false);
            if ($gateway !== '') {
                $rows->push($this->row(
                    _t('SilverShop\\Storefront.CheckoutReviewPayment', 'Payment'),
                    [GatewayInfo::niceTitle($gateway)],
                    'paymentmethod'
                ));
            }
        }

        return $rows->count() ? $rows : null;
    }

    /**
     * A notice after an unfinished payment (failed, cancelled or abandoned at the provider). Core's own
     * PaymentErrorMessage() reads a message type that silverstripe-omnipay 6 no longer writes.
     */
    public function SilverShopCheckoutPaymentNotice(): string
    {
        $order = ShoppingCart::curr();
        if (!$order instanceof Order) {
            return '';
        }
        $payment = $order->Payments()->sort(['Created' => 'DESC', 'ID' => 'DESC'])->first();
        if (!$payment || in_array((string) $payment->Status, self::PAYMENT_IN_PROGRESS, true)) {
            return '';
        }

        return _t(
            'SilverShop\\Storefront.CheckoutPaymentRetry',
            'Your payment was not completed and nothing was charged. Your order is still here, so please try again.'
        );
    }

    protected function updateOrderForm(Form $form): void
    {
        if (!CheckoutPart::isEnabled()) {
            return;
        }
        CheckoutSections::singleton()->apply($form);
        $this->finalButton($form);
        $this->optionCards($form);
    }

    protected function updateConfirmationForm(Form $form): void
    {
        $this->finalButton($form);
    }

    protected function updatePaymentMethodForm(Form $form): void
    {
        $this->optionCards($form);
    }

    protected function updateShippingMethodForm(Form $form): void
    {
        $this->optionCards($form);
    }

    /**
     * The button that places the order says so: ordering means paying.
     */
    private function finalButton(Form $form): void
    {
        if (!CheckoutPart::isEnabled()) {
            return;
        }
        $action = $form->Actions()->first();
        if ($action instanceof FormAction) {
            $action->setTitle(_t('SilverShop\\Storefront.CheckoutPlaceOrder', 'Order and pay'));
        }
    }

    private function optionCards(Form $form): void
    {
        if (!CheckoutPart::isEnabled()) {
            return;
        }
        $cards = (array) CheckoutPart::config()->get('option_cards');
        $chips = (array) CheckoutPart::config()->get('option_chips');
        foreach ($form->Fields()->dataFields() as $field) {
            if (!$field instanceof OptionsetField) {
                continue;
            }
            $name = (string) $field->getName();
            if ($this->nameMatches($name, $cards)) {
                $field->setTemplate('SilverShop/Storefront/Checkout/OptionCards');
                $field->setFieldHolderTemplate('SilverShop/Storefront/Checkout/OptionCards_holder');
                if ($this->nameMatches($name, ['ShippingMethodID'])) {
                    $this->shippingCards($field);
                }
            } elseif ($this->nameMatches($name, $chips)) {
                // Keeps the field's own template (a script may filter its options); only the holder and look change.
                $field->setFieldHolderTemplate('SilverShop/Storefront/Checkout/OptionCards_holder');
                $field->addExtraClass('silvershop-checkout-chips');
            }
        }
    }

    /**
     * @param array<int, mixed> $names
     */
    private function nameMatches(string $name, array $names): bool
    {
        foreach ($names as $candidate) {
            if ($name === $candidate || str_ends_with($name, '_' . $candidate)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Shipping methods (silvershop/shipping) as cards with name, price and description, instead of the module's
     * one-line "€4.95 - Name - Description" title. An option without a current estimate keeps its own title.
     */
    private function shippingCards(OptionsetField $field): void
    {
        $order = ShoppingCart::curr();
        if (!$order instanceof Order || !$order->hasMethod('getShippingEstimates')) {
            return;
        }
        $estimates = [];
        foreach ($order->getShippingEstimates() as $method) {
            $estimates[(int) $method->ID] = $method;
        }

        $source = [];
        foreach ($field->getSource() as $id => $title) {
            $method = $estimates[(int) $id] ?? null;
            $source[$id] = $method ? $this->shippingCard($method) : $title;
        }
        $field->setSource($source);
        $field->setTitle(_t('SilverShop\\Storefront.CheckoutSectionShipping', 'Delivery method'));
    }

    private function shippingCard(DataObject $method): DBHTMLText
    {
        // The estimate's rate (silvershop/shipping keeps it on the method object, read through getRate()).
        $rate = (float) $method->Rate;
        /** @var ShopCurrency $money */
        $money = DBField::create_field(ShopCurrency::class, $rate);
        $price = $rate > 0 ? (string) $money->Nice() : _t('SilverShop\\Storefront.Free', 'Free');
        $description = trim((string) $method->getField('Description'));

        $html = '<span class="silvershop-checkout-option__head">'
            . '<span class="silvershop-checkout-option__name">' . Convert::raw2xml((string) $method->getField('Name'))
            . '</span><span class="silvershop-checkout-option__price">' . Convert::raw2xml($price) . '</span></span>'
            . ($description !== ''
                ? '<span class="silvershop-checkout-option__description">' . Convert::raw2xml($description) . '</span>'
                : '');
        $this->getOwner()->extend('updateSilverShopShippingCard', $html, $method);

        /** @var DBHTMLText $field */
        $field = DBField::create_field('HTMLFragment', $html);

        return $field;
    }

    private function currentGroup(): ?string
    {
        $steps = CheckoutSteps::singleton();
        if (!$steps->steps() || !CheckoutPart::isEnabled()) {
            return null;
        }
        $action = (string) $this->getOwner()->getAction();
        if ($action === '' || $action === 'index') {
            $action = $steps->steps()[0];
        }

        return $steps->groupOf($action);
    }

    private function previousGroup(): ?string
    {
        $current = $this->currentGroup();
        $keys = array_keys(CheckoutSteps::singleton()->groups());
        $position = $current === null ? false : array_search($current, $keys, true);

        return $position ? $keys[$position - 1] : null;
    }

    /**
     * @param array<int, string> $lines
     */
    private function row(string $label, array $lines, string $step): ArrayData
    {
        $owner = $this->getOwner();
        $hasStep = in_array($step, CheckoutSteps::singleton()->steps(), true);
        /** @var DBHTMLText $value */
        $value = DBField::create_field('HTMLFragment', implode('<br>', array_map(
            static fn (string $line): string => Convert::raw2xml($line),
            $lines
        )));

        return ArrayData::create([
            'Label' => $label,
            'Value' => $value,
            'Link' => $hasStep ? $owner->Link($step) : '',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function addressLines(Address $address): array
    {
        // The country's own layout when silvershop-suite/address-formats is installed ("2132 JE Hoofddorp").
        if ($address->hasMethod('FormattedAddressLines')) {
            $lines = [];
            foreach ($address->FormattedAddressLines() as $line) {
                $lines[] = trim((string) $line->Line);
            }
            $lines = array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
            if ($lines) {
                return $lines;
            }
        }
        $lines = array_map('trim', explode("\n", $address->toString("\n")));

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }
}
