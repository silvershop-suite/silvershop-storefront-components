<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Confirmation;

use SilverShop\OrderConfirmation\Extension\OrderConfirmationExtension;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\View\SSViewer;

/**
 * The confirmation part: the page after ordering (thank you, payment being confirmed, failed, cancelled, already paid)
 * on the pages of silvershop-suite/order-confirmation. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that, or
 * without that module.
 */
class ConfirmationPart
{
    use Configurable;

    /**
     * Theme set that carries the page templates.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/confirmation';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet (and the checkout's, whose order lines and review it shares).
     */
    private static bool $css = true;

    /**
     * Load this part's script: it checks whether a payment came through. Without it the page refreshes itself.
     */
    private static bool $js = true;

    /**
     * Seconds between two refreshes of the page without script, while a payment is being confirmed.
     */
    private static int $refresh = 15;

    public static function isEnabled(): bool
    {
        if (!class_exists(OrderConfirmationExtension::class)) {
            return false;
        }
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }
}
