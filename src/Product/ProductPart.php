<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\SSViewer;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The product part: the page of one product. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that.
 */
class ProductPart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * Theme set that carries the product page template.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/product';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet.
     */
    private static bool $css = true;

    /**
     * Load this part's script. Without it everything can be bought, but the price stays "From" after a choice.
     */
    private static bool $js = true;

    /**
     * An option (size, colour) with more values than this is a list instead of buttons.
     */
    private static int $max_buttons = 10;

    /**
     * Data about the product for search engines. Left out when silvershop-suite/seo is installed, which has its own.
     */
    private static bool $structured_data = true;

    public static function isEnabled(): bool
    {
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }

    /**
     * @return array<string, string>
     */
    public static function get_template_global_variables(): array
    {
        return [
            'SilverShopProductPart' => 'templateSettings',
        ];
    }

    public static function templateSettings(): ArrayData
    {
        return ArrayData::create([
            'JS' => (bool) static::config()->get('js'),
        ]);
    }
}
