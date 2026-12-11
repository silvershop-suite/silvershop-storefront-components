<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\View\SSViewer;

/**
 * The email part: core's confirmation and receipt in the words of the thank-you page, as HTML and as plain text.
 * Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; core's own emails are sent before that. When
 * they are sent stays core's choice (`OrderProcessor.send_confirmation`, `Order.send_receipt`), or that of
 * silvershop-suite/order-confirmation: one per order, as soon as the order is certain (`ConfirmationEmails.enabled`).
 */
class EmailPart
{
    use Configurable;

    /**
     * Theme set that carries the email templates.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/email';

    /**
     * The shop's colour, for the button and the links: "#8a1538". Text on it and the version for dark mode are made
     * from it, so they can always be read.
     */
    private static string $colour = '#222222';

    /**
     * Send the logo along with the email, so it shows before the customer allows images. Otherwise it is loaded from
     * the site.
     */
    private static bool $embed_logo = true;

    /**
     * Allergens and how to keep it under each line (silvershop-suite/food-information).
     */
    private static bool $food_information = false;

    /**
     * Also say something about the right of withdrawal to a business customer (silvershop-suite/withdrawal): that it is
     * for consumers only.
     */
    private static bool $returns_for_business = false;

    public static function isEnabled(): bool
    {
        return in_array(self::THEME, SSViewer::get_themes(), true);
    }
}
