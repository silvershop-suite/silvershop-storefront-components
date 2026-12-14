<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\View\SSViewer;

/**
 * The checkout part: checkout page (stepped or one page), progress, order summary and review. Settings and the
 * on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that.
 * Stepped or one page is core's own choice (`SilverShop\Page\CheckoutPage.steps`).
 */
class CheckoutPart
{
    use Configurable;

    /**
     * Theme set that carries the checkout page template.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/checkout';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet.
     */
    private static bool $css = true;

    /**
     * Load this part's script. Without it the checkout works the same.
     */
    private static bool $js = true;

    /**
     * Core's checkout steps grouped for the progress bar: one entry per group with the steps (actions) it holds. A
     * step in no group gets a group of its own; a group without a configured step is left out.
     *
     * @var array<string, array<int, string>>
     */
    private static array $step_groups = [
        'contact' => ['membership', 'contactdetails'],
        'address' => ['shippingaddress', 'billingaddress'],
        'delivery' => ['shippingmethod'],
        'payment' => ['paymentmethod', 'summary'],
    ];

    /**
     * Option lists shown as cards: a field name, or the end of a namespaced one.
     *
     * @var array<int, string>
     */
    private static array $option_cards = ['ShippingMethodID', 'PaymentMethod'];

    /**
     * Option lists with many short choices shown as compact chips in a fieldset: a field name, or the end of a
     * namespaced one. Default: the delivery date picker of silvershop-suite/delivery-scheduling.
     *
     * @var array<int, string>
     */
    private static array $option_chips = ['DeliveryScheduleSlot'];

    /**
     * Seconds after placing an order in which the same checkout form sent again shows that order.
     */
    private static int $repeat_window = 1800;

    /**
     * Forms on the checkout page that work on an order already placed, not on the cart: never taken for a checkout form
     * sent again. Default: core's form to pay for a placed order again or cancel it (`OrderActionsForm`).
     *
     * @var array<int, string>
     */
    private static array $placed_order_forms = ['ActionsForm'];

    public static function isEnabled(): bool
    {
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }
}
