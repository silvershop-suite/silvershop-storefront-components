<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Search;

use SilverShop\Page\Product;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\SSViewer;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The search part: the search page of silvershop-suite/search with cards, and the filters of that module on the search
 * page and on the category part's page. Settings and the on/off switch.
 *
 * A site turns the search page on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed
 * before that. The filters on the category page come with the category part (see `category_filters`).
 */
class SearchPart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * Theme set that carries the search page template.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/search';

    /**
     * The search module's own classes: the part does nothing without them.
     */
    public const REGISTRY = 'SilverShop\Search\Facet\FacetRegistry';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet (search page and filters).
     */
    private static bool $css = true;

    /**
     * Load this part's script. Without it every filter has to be applied with a button and loads the page.
     */
    private static bool $js = true;

    /**
     * The filters of silvershop-suite/search on the category part's page.
     */
    private static bool $category_filters = true;

    /**
     * Filters left out on the category page, by name: the links to the subcategories already do what the category
     * filter does there.
     *
     * @var array<int, string>
     */
    private static array $category_hide = ['category'];

    /**
     * How many values a filter shows before "Show more". 0 shows all.
     */
    private static int $visible_options = 8;

    /**
     * How many categories an empty search result offers as a next step. 0 offers none.
     */
    private static int $empty_categories = 8;

    /**
     * The sort list of the search page, besides the search's own order, which comes first. Keys are the names the
     * search module (and its engine adapters) read from the address; false leaves one out. A site's own option gets its
     * label from the translation `SilverShop\StorefrontComponents\Search\SearchPart.Sort_<name>`.
     *
     * @var array<string, bool>
     */
    private static array $sort_options = [
        'newest' => true,
        'price_asc' => true,
        'price_desc' => true,
        'title' => true,
    ];

    public static function isEnabled(): bool
    {
        if (!static::isInstalled()) {
            return false;
        }
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }

    /**
     * Whether silvershop-suite/search is installed.
     */
    public static function isInstalled(): bool
    {
        return class_exists(self::REGISTRY);
    }

    /**
     * The label of a sort option on the search page; '' is the search's own order.
     */
    public static function sortLabel(string $name, bool $hasWords): string
    {
        return match ($name) {
            '' => $hasWords
                ? _t('SilverShop\Storefront.SortBestMatch', 'Best match')
                : (static::isSortedByName()
                    ? _t('SilverShop\Storefront.SortName', 'Name (A-Z)')
                    : _t('SilverShop\Storefront.SortRecommended', 'Recommended')),
            'title' => _t('SilverShop\Storefront.SortName', 'Name (A-Z)'),
            'newest' => _t('SilverShop\Storefront.SortNewest', 'Newest'),
            'price_asc' => _t('SilverShop\Storefront.SortPriceAsc', 'Price: low to high'),
            'price_desc' => _t('SilverShop\Storefront.SortPriceDesc', 'Price: high to low'),
            default => _t(self::class . '.Sort_' . $name, $name),
        };
    }

    /**
     * Whether products are in the order of their name by default: then "Name (A-Z)" is the default, not an option.
     */
    public static function isSortedByName(): bool
    {
        $sort = Product::config()->get('default_sort');

        return is_string($sort) && preg_match('/^"?Title"?(\s+ASC)?$/i', trim($sort)) === 1;
    }

    /**
     * @return array<string, string>
     */
    public static function get_template_global_variables(): array
    {
        return [
            'SilverShopSearchPart' => 'templateSettings',
        ];
    }

    public static function templateSettings(): ArrayData
    {
        return ArrayData::create([
            'JS' => (bool) static::config()->get('js'),
        ]);
    }
}
