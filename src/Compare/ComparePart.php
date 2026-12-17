<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Compare;

use SilverShop\Comparison\Pagetypes\ProductComparisonPage;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\View\SSViewer;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The compare part, for silvershop/comparison: the page that puts products side by side, the bar at the bottom of the
 * window with what was chosen, and the button to choose a product. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that. How
 * many products fit is the module's own setting, ProductComparisonPage.max_product_comparisons (0: no limit).
 */
class ComparePart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * Theme set that carries the page template. Not the part's own folder: Silverstripe adds every `templates` folder
     * of a module to each site, and the module's own template has another spelling (PageTypes), so on most servers this
     * one would replace a site's page with the part off as well.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/compare/pages';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet.
     */
    private static bool $css = true;

    /**
     * Load this part's script. Without it every choice opens the page with the comparison.
     */
    private static bool $js = true;

    public static function get_template_global_variables(): array
    {
        return ['SilverShopCompare' => 'comparison'];
    }

    public static function isEnabled(): bool
    {
        if (!class_exists(ProductComparisonPage::class)) {
            return false;
        }
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }

    /**
     * What this visitor compares. Null while the part is off and on a site without a page to compare on.
     */
    public static function comparison(): ?Comparison
    {
        if (!self::isEnabled()) {
            return null;
        }
        $comparison = Comparison::singleton();

        return $comparison->page() ? $comparison : null;
    }
}
