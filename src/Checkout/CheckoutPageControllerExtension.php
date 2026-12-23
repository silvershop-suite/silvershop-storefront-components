<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\Checkout;
use SilverShop\Extension\OrderManipulationExtension;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPageController;
use SilverShop\Shipping\Model\ShippingMethod;
use SilverShop\StorefrontComponents\Order\OrderDelivery;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\HiddenField;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\SecurityToken;
use SilverStripe\SiteConfig\SiteConfig;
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

    private static array $allowed_actions = ['silvershopdelivery', 'silvershopshipping'];

    /**
     * Hidden field on the form that places the order: the order as the customer saw it.
     */
    public const SEEN_FIELD = 'SilverShopCheckoutSeen';

    private const CHANGED_SESSION = 'SilverShop.CheckoutChanged';

    /**
     * The order whose shipping method was saved by the script in the delivery step, without "Continue" yet.
     */
    private const SHIPPING_SESSION = 'SilverShop.CheckoutShippingUnconfirmed';

    /**
     * The notice of this request, once read (reading clears it from the session).
     */
    private ?string $changedNotice = null;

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
        $order = ShoppingCart::curr();
        if ($order instanceof Order) {
            OrderDelivery::singleton()->clear($order);
        }
        if (CheckoutPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/checkout/client/checkout.css');
        }
        if (CheckoutPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/base/client/sticky.js', ['type' => 'module']);
            Requirements::javascript(self::MODULE . 'parts/checkout/client/checkout.js', ['type' => 'module']);
        }
    }

    /**
     * Opening a later step while an earlier one is unfinished (a direct link, an expired session, a new cart) goes to
     * the first unfinished step instead, so nothing is filled in on top of missing details. Core does the same for the
     * summary only. The payment page gets the part's title ({@see paymentPage()}).
     *
     * @return HTTPResponse|array<string, mixed>|null
     */
    public function beforeCallActionHandler(HTTPRequest $request, string $action): HTTPResponse|array|null
    {
        if (!CheckoutPart::isEnabled()) {
            return null;
        }
        if (!$request->isGET()) {
            return $this->repeatedSubmit($action) ?? $this->changedSinceSeen($request, $action);
        }
        if (strtolower($action) === 'payment') {
            // The payment page comes after every step.
            $unfinished = $this->firstIncompleteStep();

            return $unfinished === null
                ? $this->paymentPage()
                : $this->getOwner()->redirect($this->getOwner()->Link($unfinished));
        }
        $instead = CheckoutSteps::singleton()->insteadOf(strtolower($action));
        if ($instead !== null) {
            return $this->getOwner()->redirect($this->getOwner()->Link($instead));
        }
        $steps = CheckoutSteps::singleton()->steps();
        $wanted = array_search(strtolower($action), $steps, true);
        $first = $this->firstIncompleteStep();
        $stop = $first === null ? false : array_search($first, $steps, true);
        if ($wanted === false || $stop === false || $wanted <= $stop) {
            return null;
        }

        return $this->getOwner()->redirect($this->getOwner()->Link($first));
    }

    /**
     * The progress bar: one item per group with Title, Link (finished groups only) and State (done, current, next).
     * A group only counts as done when core has its details; null for the one-page checkout.
     */
    public function SilverShopCheckoutProgress(): ?ArrayList
    {
        if ($this->isPaymentPage()) {
            return $this->progressDone();
        }
        $current = $this->currentGroup();
        if ($current === null) {
            return null;
        }

        $steps = CheckoutSteps::singleton();
        $first = $this->firstIncompleteStep();
        $unfinished = $first === null ? null : $steps->groupOf($first);
        $list = ArrayList::create();
        $passed = false;
        foreach ($steps->groups() as $group => $groupSteps) {
            $passed = $passed || $group === $unfinished;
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
        if ($this->isPaymentPage()) {
            $summary = in_array('summary', CheckoutSteps::singleton()->steps(), true);

            return (string) $this->getOwner()->Link($summary ? 'summary' : null);
        }
        $previous = $this->previousGroup();
        if ($previous === null) {
            return (string) CartPage::find_link();
        }

        return (string) $this->getOwner()->Link(CheckoutSteps::singleton()->groups()[$previous][0]);
    }

    public function SilverShopCheckoutBackLabel(): string
    {
        if ($this->isPaymentPage()) {
            return _t('SilverShop\\Storefront.CheckoutBackToOrder', 'Back to your order');
        }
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

        $details = OrderDetails::singleton();
        $rows = ArrayList::create();
        $contact = $details->contact($order);
        if ($contact) {
            $label = _t('SilverShop\\Storefront.CheckoutReviewContact', 'Contact');
            $rows->push($this->row($label, $contact, 'contactdetails'));
        }

        // Picked up in the store (silvershop-suite/click-and-collect): the address is not where it goes, so it is shown
        // as the billing address, as on the page after ordering.
        // The same with nothing to deliver.
        $isPickup = $details->isPickup($order) || !$details->hasDelivery($order);
        $shipping = $order->ShippingAddress();
        $isSame = $details->hasSameAddress($order);
        if ($shipping->exists() && !$isPickup) {
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewDelivery', 'Delivery address'),
                $details->address($shipping),
                'shippingaddress'
            ));
        }
        $billing = $order->BillingAddress();
        if ($billing->exists()) {
            $lines = match (true) {
                $isSame && $isPickup => $details->address($shipping),
                $isSame => [_t('SilverShop\\Storefront.CheckoutReviewSameAddress', 'Same as the delivery address')],
                default => $details->address($billing),
            };
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewBilling', 'Billing address'),
                $lines,
                // Typed in the address step when it is the same address.
                $isSame && $isPickup ? 'shippingaddress' : 'billingaddress'
            ));
        }

        $method = $order->hasMethod('ShippingMethod') ? $order->ShippingMethod() : null;
        if ($method && $method->exists()) {
            // The chosen date and time goes with the method, and the store or parcel point to collect from.
            $row = $this->row(
                _t('SilverShop\\Storefront.CheckoutReviewShipping', 'Delivery'),
                array_values(array_filter([(string) $method->Name, $details->moment($order)])),
                'shippingmethod'
            );
            $store = $details->deliveryPlace($order);
            $value = $row->getField('Value');
            if ($store !== '' && $value instanceof DBHTMLText) {
                $row->setField('Value', DBField::create_field('HTMLFragment', $value->getValue() . '<br>' . $store));
            }
            $rows->push($row);
        }

        $gift = $details->gift($order);
        if ($gift) {
            $steps = CheckoutSteps::singleton()->steps();
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewGift', 'Gift'),
                $gift,
                in_array('shippingmethod', $steps, true) ? 'shippingmethod' : 'shippingaddress'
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
        CheckoutSections::singleton()->leaveOutDelivery($form);
        // Then: it may save the delivery choice on the order, which the order as seen below then includes.
        $estimates = OnePageShipping::singleton()->prepare($form, $this->getOwner()->getRequest());
        CheckoutSections::singleton()->apply($form);
        $this->finalButton($form);
        $this->terms($form);
        $this->optionCards($form, $estimates);
        $this->seenField($form);
    }

    /**
     * For the script on the one-page checkout: saves the delivery address and shipping method sent (the whole form,
     * nothing else is saved) and answers with the delivery options for that address, the order summary and the order
     * as now shown, as JSON.
     */
    public function silvershopdelivery(HTTPRequest $request): HTTPResponse
    {
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        $owner = $this->getOwner();
        $response = HTTPResponse::create()->addHeader('Content-Type', 'application/json; charset=utf-8');
        $form = CheckoutPart::isEnabled() && $request->isPOST() ? $owner->OrderForm() : null;
        $shipping = OnePageShipping::singleton();
        $estimates = $form instanceof Form && $form->getSecurityToken()->checkRequest($request)
            ? $shipping->update($form, $request->postVars())
            : null;
        $field = $form instanceof Form ? $shipping->field($form) : null;
        $order = ShoppingCart::curr();
        if ($estimates === null || !$field || !$order instanceof Order) {
            return $response->setStatusCode(400)->setBody('{}');
        }

        $this->shippingCards($field, $estimates);
        /** @var ShopCurrency $total */
        $total = DBField::create_field(ShopCurrency::class, $order->getField('Total'));

        return $response->setBody((string) json_encode([
            'holder' => $field->HolderID(),
            'field' => (string) $field->FieldHolder(),
            'summary' => (string) $owner->renderWith('SilverShop/Storefront/Checkout/CheckoutSummary'),
            'seen' => $this->fingerprint($order),
            // Read out by a screen reader, with what is said above the options.
            'message' => trim(Convert::xml2raw((string) $field->getDescription()) . ' ' . _t(
                'SilverShop\\Storefront.CheckoutDeliveryUpdated',
                'Delivery options updated. Total: {total}',
                ['total' => $total->Nice()]
            )),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * The card form on core's payment page: labels, autofill, the expiry date as a group and the amount on the button.
     */
    protected function updatePaymentForm(Form $form): void
    {
        if (!CheckoutPart::isEnabled()) {
            return;
        }
        $order = ShoppingCart::curr();
        CardFields::singleton()->apply($form, $order instanceof Order ? $order : null);
    }

    protected function updateConfirmationForm(Form $form): void
    {
        $this->finalButton($form);
        $this->terms($form);
        $this->seenField($form);
    }

    private function seenField(Form $form): void
    {
        $order = ShoppingCart::curr();
        if (!CheckoutPart::isEnabled() || !$order instanceof Order) {
            return;
        }
        $form->Fields()->push(HiddenField::create(self::SEEN_FIELD, '', $this->fingerprint($order)));
    }

    /**
     * The address step after the contact step: the name in the address starts as the name just given, instead of
     * asking it again. The customer can still change it (a parcel for someone else).
     */
    protected function updateShippingAddressForm(Form $form): void
    {
        $this->nameFromContact($form);
    }

    protected function updateBillingAddressForm(Form $form): void
    {
        $this->nameFromContact($form);
    }

    private function nameFromContact(Form $form): void
    {
        $order = ShoppingCart::curr();
        if (!CheckoutPart::isEnabled() || !$order instanceof Order) {
            return;
        }
        foreach (['FirstName', 'Surname'] as $name) {
            $value = trim((string) $order->getField($name));
            if ($value === '') {
                continue;
            }
            foreach ($form->Fields()->dataFields() as $field) {
                // Only an empty field: a saved address, the customer's own input or a refused form keep theirs.
                $isEmpty = trim((string) $field->dataValue()) === '';
                if ($isEmpty && str_ends_with((string) $field->getName(), '_' . $name)) {
                    $field->setValue($value);
                }
            }
        }
    }

    protected function updatePaymentMethodForm(Form $form): void
    {
        $this->optionCards($form);
    }

    protected function updateShippingMethodForm(Form $form): void
    {
        $this->optionCards($form);
        if (CheckoutPart::isEnabled()) {
            // With script, the summary beside the step follows the chosen method ({@see silvershopshipping()}).
            $form->setAttribute('data-silvershop-checkout-delivery', $this->getOwner()->Link('silvershopshipping'));
            $form->setAttribute('data-silvershop-checkout-delivery-method', 'ShippingMethodID');
        }
    }

    /**
     * For the script in the delivery step of the stepped checkout: saves the shipping method chosen (one offered for
     * the order's address) and answers with the order summary as JSON, so the shipping cost and total beside the step
     * are right before "Continue". Until "Continue" the step counts as unfinished: what goes with the method (a
     * delivery time, gift options) is only saved there. Without script the summary follows after "Continue".
     */
    public function silvershopshipping(HTTPRequest $request): HTTPResponse
    {
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        $owner = $this->getOwner();
        $response = HTTPResponse::create()->addHeader('Content-Type', 'application/json; charset=utf-8');
        $order = ShoppingCart::curr();
        $id = $request->postVar('ShippingMethodID');
        $isValid = CheckoutPart::isEnabled() && $request->isPOST() && $order instanceof Order && is_numeric($id)
            && $order->hasMethod('getShippingEstimates') && SecurityToken::inst()->checkRequest($request);
        $method = $isValid ? $order->getShippingEstimates()->find('ID', (int) $id) : null;
        if (!$method instanceof ShippingMethod || !$order->hasMethod('setShippingMethod')) {
            return $response->setStatusCode(400)->setBody('{}');
        }
        try {
            $saved = $order->setShippingMethod($method) !== false;
        } catch (\Exception) {
            $saved = false;
        }
        if ($saved) {
            $order->calculate();
            $order->write();
            $request->getSession()->set(self::SHIPPING_SESSION, (int) $order->ID);
        }
        /** @var ShopCurrency $total */
        $total = DBField::create_field(ShopCurrency::class, $order->getField('Total'));

        return $response->setBody((string) json_encode([
            'summary' => (string) $owner->renderWith('SilverShop/Storefront/Checkout/CheckoutSummary'),
            'message' => _t(
                'SilverShop\\Storefront.CheckoutSummaryUpdated',
                'Order summary updated. Total: {total}',
                ['total' => $total->Nice()]
            ),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * "Continue" in the delivery step: the method and what goes with it are saved.
     */
    protected function onSetShippingMethod(): void
    {
        $this->getOwner()->getRequest()->getSession()->clear(self::SHIPPING_SESSION);
    }

    /**
     * A method the script saved without "Continue" leaves the delivery step unfinished: a later step (or the progress
     * link to it) goes there first, so the delivery time and gift options are saved for that method too.
     *
     * @param array<string, mixed> $steps
     */
    protected function updateFirstIncompleteCheckoutStep(
        ArrayData $result,
        ?Order $order = null,
        array $steps = []
    ): void {
        $session = $this->getOwner()->getRequest()->getSession();
        $pending = (int) $session->get(self::SHIPPING_SESSION);
        if (!CheckoutPart::isEnabled() || $pending === 0 || !$order instanceof Order) {
            return;
        }
        if ($pending !== (int) $order->ID) {
            $session->clear(self::SHIPPING_SESSION);

            return;
        }
        $names = array_keys($steps);
        $shipping = array_search('shippingmethod', $names, true);
        $step = (string) $result->getField('Step');
        $current = $step === '' ? false : array_search($step, $names, true);
        if (!OrderDelivery::singleton()->isNeeded($order)) {
            $session->clear(self::SHIPPING_SESSION);

            return;
        }
        if ($shipping !== false && ($current === false || $current > $shipping)) {
            $result->setField('Step', 'shippingmethod');
        }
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

    /**
     * Agreeing to the terms in one plain sentence, whatever the title of the terms page. The page opens in a new tab,
     * so the order stays on the screen.
     */
    private function terms(Form $form): void
    {
        $page = SiteConfig::current_site_config()->TermsPage();
        if (!CheckoutPart::isEnabled() || !$page->exists()) {
            return;
        }
        foreach ($form->Fields()->dataFields() as $field) {
            if ($this->nameMatches((string) $field->getName(), ['ReadTermsAndConditions'])) {
                // core passes its own HTML label the same way
                // @phpstan-ignore argument.type
                $field->setTitle(DBField::create_field('HTMLFragment', _t(
                    'SilverShop\\Storefront.CheckoutTerms',
                    'I agree to the <a href="{link}" target="_blank">terms and conditions</a>',
                    ['link' => Convert::raw2att($page->Link())]
                )));
            }
        }
    }

    private function optionCards(Form $form, ?SS_List $estimates = null): void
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
                    $this->shippingCards($field, $estimates);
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
     *
     * @param SS_List|null $estimates the methods with their rate; default: the estimates for the order's address
     */
    private function shippingCards(OptionsetField $field, ?SS_List $estimates = null): void
    {
        $order = ShoppingCart::curr();
        if (!$order instanceof Order || ($estimates === null && !$order->hasMethod('getShippingEstimates'))) {
            return;
        }
        $methods = [];
        foreach ($estimates ?? $order->getShippingEstimates() as $method) {
            $methods[(int) $method->ID] = $method;
        }

        $source = [];
        foreach ($field->getSource() as $id => $title) {
            $method = $methods[(int) $id] ?? null;
            $source[$id] = $method ? $this->shippingCard($method) : $title;
        }
        $field->setSource($source);
        $field->setTitle(_t('SilverShop\\Storefront.CheckoutSectionShipping', 'Delivery method'));
    }

    private function shippingCard(DataObject $method): DBHTMLText
    {
        // The estimate's rate (silvershop/shipping keeps it on the method object, read through getRate()); none yet
        // for a method that needs the delivery address before it has one (one page).
        $rate = $method->hasMethod('getRate') ? $method->getRate() : $method->getField('Rate');
        /** @var ShopCurrency $money */
        $money = DBField::create_field(ShopCurrency::class, (float) $rate);
        $price = match (true) {
            $rate === null => _t('SilverShop\\Storefront.CheckoutShippingCostLater', 'Cost depends on the address'),
            (float) $rate > 0 => (string) $money->Nice(),
            default => _t('SilverShop\\Storefront.Free', 'Free'),
        };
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

    /**
     * The order changed between showing the form that places it and sending it: core removes an item that is no
     * longer for sale, or a price, shipping cost or discount changed. Never charge for something else than the
     * customer saw: back to the order with a notice.
     */
    private function changedSinceSeen(HTTPRequest $request, string $action): ?HTTPResponse
    {
        $seen = (string) $request->postVar(self::SEEN_FIELD);
        $order = ShoppingCart::curr();
        if ($seen === '' || !in_array($action, ['ConfirmationForm', 'OrderForm'], true) || !$order instanceof Order) {
            return null;
        }
        if (hash_equals($this->fingerprint($order), $seen)) {
            return null;
        }
        $request->getSession()->set(self::CHANGED_SESSION, true);
        $owner = $this->getOwner();
        $summary = in_array('summary', CheckoutSteps::singleton()->steps(), true);

        return $owner->redirect($summary ? $owner->Link('summary') : $owner->Link());
    }

    /**
     * The order's lines, quantities and total, as one value.
     */
    private function fingerprint(Order $order): string
    {
        $lines = [];
        foreach ($order->Items() as $item) {
            $lines[] = $item->ID . ':' . $item->Quantity;
        }
        sort($lines);

        return md5(implode(',', $lines) . '|' . number_format((float) $order->Total(), 2, '.', ''));
    }

    /**
     * Shown once after {@see changedSinceSeen()} sent the customer back.
     */
    public function SilverShopCheckoutChangedNotice(): string
    {
        if ($this->changedNotice !== null) {
            return $this->changedNotice;
        }
        $session = $this->getOwner()->getRequest()->getSession();
        if (!$session->get(self::CHANGED_SESSION)) {
            return $this->changedNotice = '';
        }
        $session->clear(self::CHANGED_SESSION);

        return $this->changedNotice = _t(
            'SilverShop\\Storefront.CheckoutChanged',
            'Your order changed before it was placed, for example because an item is no longer available. Nothing '
            . 'was charged. Please check your order and place it again.'
        );
    }

    /**
     * A checkout form sent again after the order was placed (a double click without script, the back button, a second
     * tab): the cart is gone, so core can't build the form. Show the order just placed instead, or the empty checkout.
     */
    private function repeatedSubmit(string $action): ?HTTPResponse
    {
        if (!str_ends_with($action, 'Form') || ShoppingCart::curr() instanceof Order) {
            return null;
        }
        // Paying again for a placed order (or cancelling it) has no cart by nature: let core's form handle it.
        $placed = array_map('strtolower', (array) CheckoutPart::config()->get('placed_order_forms'));
        if (in_array(strtolower($action), $placed, true)) {
            return null;
        }
        $owner = $this->getOwner();
        $ids = OrderManipulationExtension::get_session_order_ids() ?? [];
        $order = $ids ? Order::get()->byID((int) max($ids)) : null;
        $recent = $order instanceof Order && $order->Placed
            && strtotime((string) $order->Placed) > time() - (int) CheckoutPart::config()->get('repeat_window');

        return $owner->redirect($recent ? $order->Link() : $owner->Link());
    }

    /**
     * Core's first step without its details (contact, address, payment method), or null when all are there.
     */
    private function firstIncompleteStep(): ?string
    {
        $owner = $this->getOwner();
        if (!ShoppingCart::curr() instanceof Order || !$owner->hasMethod('getFirstIncompleteCheckoutStep')) {
            return null;
        }
        try {
            $step = $owner->getFirstIncompleteCheckoutStep();
        } catch (\TypeError) {
            // Core 6.3 passes a new cart's unset address ID (null) to an int parameter, so there is no address yet:
            // the contact details when those are missing too, else the address.
            $steps = CheckoutSteps::singleton()->steps();
            $order = ShoppingCart::curr();
            if (in_array('contactdetails', $steps, true) && trim((string) $order->Email) === '') {
                return 'contactdetails';
            }

            return in_array('shippingaddress', $steps, true) ? 'shippingaddress' : null;
        }

        return is_string($step) && $step !== '' ? $step : null;
    }

    /**
     * Core's payment page as core's payment() builds it, with the part's title: core's is "Make Payment", in English
     * only. Rendered by the controller like core's own result; without a cart core's own action redirects.
     *
     * @return array<string, mixed>|null
     */
    private function paymentPage(): ?array
    {
        $owner = $this->getOwner();
        if (!$owner->Cart()) {
            return null;
        }

        return [
            'Title' => _t('SilverShop\\Storefront.CheckoutGroupPayment', 'Payment'),
            'OrderForm' => $owner->PaymentForm(),
        ];
    }

    /**
     * Core's payment page (`checkout/payment`), after the last step.
     */
    private function isPaymentPage(): bool
    {
        return CheckoutPart::isEnabled() && strtolower((string) $this->getOwner()->getAction()) === 'payment';
    }

    /**
     * The progress bar on the payment page: every step done, each linking back. Null for the one-page checkout.
     */
    private function progressDone(): ?ArrayList
    {
        $steps = CheckoutSteps::singleton();
        if (!$steps->steps()) {
            return null;
        }
        $list = ArrayList::create();
        foreach ($steps->groups() as $group => $groupSteps) {
            $list->push(ArrayData::create([
                'Title' => $steps->title($group),
                'Link' => $this->getOwner()->Link($groupSteps[0]),
                'State' => 'done',
            ]));
        }

        return $list;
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

        return ArrayData::create([
            'Label' => $label,
            'Value' => OrderDetails::singleton()->html($lines),
            'Link' => $hasStep ? $owner->Link($step) : '',
        ]);
    }
}
