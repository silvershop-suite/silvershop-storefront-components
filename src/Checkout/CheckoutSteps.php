<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Page\CheckoutPage;
use SilverStripe\Core\Injector\Injectable;

/**
 * Core's checkout steps as groups for the progress bar: which group a step belongs to, its title and intro.
 */
class CheckoutSteps
{
    use Injectable;

    /**
     * The configured steps (actions) in order. Empty for the one-page checkout.
     *
     * @return array<int, string>
     */
    public function steps(): array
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
            'address' => _t('SilverShop\\Storefront.CheckoutGroupAddressIntro', 'Where should we deliver your order?'),
            'delivery' => _t(
                'SilverShop\\Storefront.CheckoutGroupDeliveryIntro',
                'How would you like to receive your order?'
            ),
            'payment' => _t('SilverShop\\Storefront.CheckoutGroupPaymentIntro', 'Check your order and pay.'),
            default => '',
        };
    }
}
