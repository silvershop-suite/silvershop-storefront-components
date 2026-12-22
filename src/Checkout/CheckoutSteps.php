<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\Page\CheckoutPage;
use SilverShop\StorefrontComponents\Order\OrderDelivery;
use SilverStripe\Core\Injector\Injectable;

/**
 * Core's checkout steps as groups for the progress bar: which group a step belongs to, its title and intro.
 */
class CheckoutSteps
{
    use Injectable;

    private const DELIVERY = 'shippingmethod';

    /**
     * The configured steps (actions) in order, without the delivery step when the cart has nothing to deliver. Empty
     * for the one-page checkout.
     *
     * @return array<int, string>
     */
    public function steps(): array
    {
        $steps = $this->configured();

        return $this->isWithoutDelivery() ? array_values(array_diff($steps, [self::DELIVERY])) : $steps;
    }

    /**
     * For the delivery step of a cart with nothing to deliver: the step to go to instead. Null for another step.
     */
    public function insteadOf(string $step): ?string
    {
        if ($step !== self::DELIVERY || !$this->isWithoutDelivery()) {
            return null;
        }
        $steps = $this->configured();
        $place = array_search($step, $steps, true);

        return $place === false ? null : ($steps[$place + 1] ?? null);
    }

    private function isWithoutDelivery(): bool
    {
        $order = ShoppingCart::curr();

        return $order instanceof Order && !OrderDelivery::singleton()->isNeeded($order);
    }

    /**
     * @return array<int, string>
     */
    private function configured(): array
    {
        return array_map('strval', array_keys((array) CheckoutPage::config()->get('steps')));
    }

    /**
     * The groups that hold at least one configured step, in step order.
     *
     * @return array<string, array<int, string>> group key => its configured steps
     */
    public function groups(): array
    {
        $configured = (array) CheckoutPart::config()->get('step_groups');
        $groups = [];
        foreach ($this->steps() as $step) {
            $key = $step;
            foreach ($configured as $group => $members) {
                if (in_array($step, (array) $members, true)) {
                    $key = (string) $group;
                    break;
                }
            }
            $groups[$key][] = $step;
        }

        return $groups;
    }

    /**
     * The group of a step, or null when the step isn't configured.
     */
    public function groupOf(string $step): ?string
    {
        foreach ($this->groups() as $group => $steps) {
            if (in_array($step, $steps, true)) {
                return $group;
            }
        }

        return null;
    }

    public function title(string $group): string
    {
        return match ($group) {
            'contact' => _t('SilverShop\\Storefront.CheckoutGroupContact', 'Contact details'),
            'address' => _t('SilverShop\\Storefront.CheckoutGroupAddress', 'Address'),
            'delivery' => _t('SilverShop\\Storefront.CheckoutGroupDelivery', 'Delivery'),
            'payment' => _t('SilverShop\\Storefront.CheckoutGroupPayment', 'Payment'),
            default => ucfirst($group),
        };
    }

    public function intro(string $group): string
    {
        return match ($group) {
            'contact' => _t(
                'SilverShop\\Storefront.CheckoutGroupContactIntro',
                'Your name and email address, for the order confirmation.'
            ),
            'address' => $this->isWithoutDelivery()
                ? _t('SilverShop\\Storefront.CheckoutGroupBillingIntro', 'The address for the invoice.')
                : _t('SilverShop\\Storefront.CheckoutGroupAddressIntro', 'Where should we deliver your order?'),
            'delivery' => _t(
                'SilverShop\\Storefront.CheckoutGroupDeliveryIntro',
                'How would you like to receive your order?'
            ),
            'payment' => _t('SilverShop\\Storefront.CheckoutGroupPaymentIntro', 'Check your order and pay.'),
            default => '',
        };
    }
}
