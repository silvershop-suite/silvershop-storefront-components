<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Brands;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\View\SSViewer;

/**
 * The brands part: the pages of silvershop-suite/brands, all brands from A to Z and one brand with its products as
 * cards. A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that.
 */
class BrandsPart
{
    use Configurable;

    /**
     * Theme set that carries the page templates.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/brands';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet (and the product card's and the list's, which a brand's page shows).
     */
    private static bool $css = true;

    public static function isEnabled(): bool
    {
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }
}
