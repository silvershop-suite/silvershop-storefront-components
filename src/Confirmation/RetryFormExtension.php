<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Confirmation;

use SilverShop\Forms\OrderActionsForm;
use SilverShop\Model\Order;
use SilverShop\Page\CheckoutPageController;
use SilverShop\StorefrontComponents\Checkout\CardFields;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Omnipay\GatewayFieldsFactory;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\View\Requirements;

/**
 * Core's form to pay a placed order again (`OrderActionsForm`) on the checkout page, the same whether it is shown or
 * sent: the card fields as on the checkout's payment page ({@see CardFields}) under a legend, the fields that every
 * offered method needs marked as required, and the amount on the button. The checkout part's script shows the card
 * fields only for a method that takes them; core's script is left out (it hides every holder, then shows only the
 * innermost one of each field, so the group around the expiry month and year stays hidden). Does nothing while the
 * confirmation part is off, or on another page than the checkout.
 *
 * @extends Extension<OrderActionsForm&static>
 */
class RetryFormExtension extends Extension
{
    public const PAY_ACTION = 'action_dopayment';

    /**
     * Core's script that shows and hides the card fields per payment method.
     */
    private const CORE_SCRIPT = 'silvershop/core:client/dist/javascript/order-actions-form.js';

    /**
     * The card fields core's validator asks for, for a method that takes the card on the shop's own page.
     */
    private const CARD = ['type', 'name', 'number', 'startMonth', 'startYear', 'expiryMonth', 'expiryYear', 'cvv',
        'issueNumber'];

    protected function updateForm(Order $order): void
    {
        $form = $this->getOwner();
        if (!ConfirmationPart::isEnabled() || !$form->getController() instanceof CheckoutPageController) {
            return;
        }
        CardFields::singleton()->apply($form, $order, self::PAY_ACTION);

        $cards = $this->cardFields($form);
        if (!$cards instanceof CompositeField) {
            return;
        }
        Requirements::block(self::CORE_SCRIPT);
        $cards->setLegend(_t('SilverShop\\Storefront.ConfirmationCardDetails', 'Card details'));
        $cards->addExtraClass('silvershop-checkout-card');
        // Core leaves the group of a card's start date in place after taking out its fields.
        foreach ($cards->getChildren()->toArray() as $child) {
            if ($child instanceof CompositeField && $child->getChildren()->dataFields() === []) {
                $cards->getChildren()->remove($child);
            }
        }
        foreach ($this->alwaysRequired($form) as $name) {
            $form->Fields()->dataFieldByName($name)
                ?->setAttribute('required', 'required')
                ->setAttribute('aria-required', 'true');
        }
    }

    /**
     * The fieldset core puts the card fields in, or null when no offered method takes a card on this page.
     */
    private function cardFields(Form $form): ?CompositeField
    {
        foreach ($form->Fields() as $field) {
            if ($field instanceof CompositeField && $field->hasExtraClass('silvershop-credit-card')) {
                return $field;
            }
        }

        return null;
    }

    /**
     * The card fields that are needed whichever method is chosen: only when every offered method takes the card here.
     * Otherwise the script marks them for the chosen method, and without script the server asks for them.
     *
     * @return list<string>
     */
    private function alwaysRequired(Form $form): array
    {
        $method = $form->Fields()->dataFieldByName('PaymentMethod');
        $gateways = $method instanceof OptionsetField ? array_keys($method->getSource()) : [];
        $factory = GatewayFieldsFactory::create(null);
        $sets = [];
        foreach ($gateways as $gateway) {
            $gateway = (string) $gateway;
            if (GatewayInfo::isManual($gateway) || GatewayInfo::isOffsite($gateway)) {
                return [];
            }
            $sets[] = (array) $factory->getFieldName(
                array_values(array_intersect(self::CARD, GatewayInfo::requiredFields($gateway)))
            );
        }

        return match (count($sets)) {
            0 => [],
            1 => $sets[0],
            default => array_values(array_intersect(...$sets)),
        };
    }
}
