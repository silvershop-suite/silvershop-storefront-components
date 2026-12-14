<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Category;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\SSViewer;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The category part: the page with the products of a category. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that.
 */
class CategoryPart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * Theme set that carries the category page template.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/category';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet.
     */
    private static bool $css = true;

    /**
     * Load this part's script. Without it the sort list has a button.
     */
    private static bool $js = true;

    /**
     * The sort list, besides the shop's own order (`SilverShop\Page\Product.default_sort`), which always comes first:
     * name in the address (`?sort=newest`) => what DataList::sort() takes. False or null leaves one out, and so does a
     * field that products don't have: "Best rated" is only there with silvershop-suite/reviews, which keeps the average
     * on the product. A site's own option gets its label from the translation
     * `SilverShop\StorefrontComponents\Category\CategoryPart.Sort_<name>`.
     *
     * @var array<string, array<string, string>|false|null>
     */
    private static array $sort_options = [
        'name' => ['Title' => 'ASC', 'ID' => 'ASC'],
        'newest' => ['Created' => 'DESC', 'ID' => 'DESC'],
        'price-asc' => ['BasePrice' => 'ASC', 'Title' => 'ASC', 'ID' => 'ASC'],
        'price-desc' => ['BasePrice' => 'DESC', 'Title' => 'ASC', 'ID' => 'ASC'],
        'rating' => ['AverageRating' => 'DESC', 'Title' => 'ASC', 'ID' => 'ASC'],
    ];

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
            'SilverShopCategoryPart' => 'templateSettings',
        ];
    }

    public static function templateSettings(): ArrayData
    {
        return ArrayData::create([
            'JS' => (bool) static::config()->get('js'),
        ]);
    }
}
