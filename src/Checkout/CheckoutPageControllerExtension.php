<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Checkout\Checkout;
use SilverShop\Extension\OrderManipulationExtension;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverShop\Page\CartPage;
use SilverShop\Page\CheckoutPageController;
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

    private static array $allowed_actions = ['silvershopdelivery'];

    /**
     * Hidden field on the form that places the order: the order as the customer saw it.
     */
    public const SEEN_FIELD = 'SilverShopCheckoutSeen';

    private const CHANGED_SESSION = 'SilverShop.CheckoutChanged';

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
     * summary only.
     */
    public function beforeCallActionHandler(HTTPRequest $request, string $action): ?HTTPResponse
    {
        if (!CheckoutPart::isEnabled()) {
            return null;
        }
        if (!$request->isGET()) {
            return $this->repeatedSubmit($action) ?? $this->changedSinceSeen($request, $action);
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
        $shipping = $order->ShippingAddress();
        $billing = $order->BillingAddress();
        $contact = array_values(array_unique(array_filter([
            trim($order->FirstName . ' ' . $order->Surname),
            trim((string) ($billing->Company ?: $shipping->Company)),
            (string) $order->Email,
            trim((string) ($shipping->Phone ?: $billing->Phone)),
        ])));
        // The VAT number of a business order (silvershop-suite/vat-compliance).
        $vat = $order->hasField('VATNumber') ? trim((string) $order->getField('VATNumber')) : '';
        if ($vat !== '') {
            $contact[] = _t('SilverShop\\Storefront.CheckoutReviewVat', 'VAT number: {number}', ['number' => $vat]);
        }
        if ($contact) {
            $label = _t('SilverShop\\Storefront.CheckoutReviewContact', 'Contact');
            $rows->push($this->row($label, $contact, 'contactdetails'));
        }

        if ($shipping->exists()) {
            $rows->push($this->row(
                _t('SilverShop\\Storefront.CheckoutReviewDelivery', 'Delivery address'),
                $this->addressLines($shipping),
                'shippingaddress'
            ));
        }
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

        $gift = $this->giftLines($order);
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
        // First: it may save the delivery choice on the order, which the order as seen below then includes.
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
            'message' => _t(
                'SilverShop\\Storefront.CheckoutDeliveryUpdated',
                'Delivery options updated. Total: {total}',
                ['total' => $total->Nice()]
            ),
        ], JSON_THROW_ON_ERROR));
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
        $owner = $this->getOwner();
        $ids = OrderManipulationExtension::get_session_order_ids() ?? [];
        $order = $ids ? Order::get()->byID((int) max($ids)) : null;
        $recent = $order instanceof Order && $order->Placed
            && strtotime((string) $order->Placed) > time() - (int) CheckoutPart::config()->get('repeat_window');

        return $owner->redirect($recent ? $owner->Link('order/' . $order->ID) : $owner->Link());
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
     * The gift options of the order (silvershop-suite/gift-wrap): the wrapping and the message, or empty when the
     * order isn't a gift.
     *
     * @return array<int, string>
     */
    private function giftLines(Order $order): array
    {
        if (!$order->hasField('IsGift') || !$order->getField('IsGift')) {
            return [];
        }
        $lines = [];
        $wrap = $order->hasMethod('GiftWrapOption') ? $order->GiftWrapOption() : null;
        if ($wrap && $wrap->exists()) {
            $lines[] = (string) $wrap->Title;
        }
        $message = trim((string) $order->getField('GiftMessage'));
        if ($message !== '') {
            $lines[] = '“' . $message . '”';
        }

        return $lines ?: [_t('SilverShop\\Storefront.CheckoutReviewGiftYes', 'Yes, this is a gift')];
    }

    /**
     * @return array<int, string>
     */
    private function addressLines(Address $address): array
    {
        $lines = $this->layoutLines($address);
        // A business order's company name heads the address, also where the country's layout leaves it out.
        $company = trim((string) $address->Company);
        if ($company !== '' && !in_array($company, $lines, true)) {
            array_unshift($lines, $company);
        }

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private function layoutLines(Address $address): array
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
