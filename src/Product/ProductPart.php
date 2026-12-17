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

    /**
     * The shape of the photos on the product page and on product cards when neither the product nor one of its
     * categories has one ("Photo shape" in the CMS, see {@see PhotoShape}): a name from `photo_shapes`. Null: none, so
     * the stylesheet decides (square, unless a theme sets --silvershop-photo-ratio).
     */
    private static ?string $photo_shape = null;

    /**
     * The photo shapes to choose from, by name: the ratio of width to height, or "auto" for the photo's own. A site
     * adds one with a rule for its class in its own stylesheet (`.silvershop-product-images--tall` and
     * `.silvershop-card--tall` set --silvershop-photo-ratio), or leaves one out with false.
     *
     * @var array<string, string|false|null>
     */
    private static array $photo_shapes = [
        'square' => '1:1',
        'portrait' => '4:5',
        'landscape' => '4:3',
        'natural' => PhotoShape::AUTO,
    ];

    /**
     * What modules and the site show on the page, by name. The page has five places: `above-title`, `below-title`,
     * `below-price`, `below-button` and `sections` (under the photos and the form, over the full width).
     *
     * - `place`: one of those.
     * - `sort`: the order within the place, from low to high.
     * - `template`: shows the block, in the scope of the product page. It also gets `$BlockName`. A block that shows
     *   nothing leaves nothing behind, so a heading belongs in the template.
     * - `when`: optional, a method or field of the product or the page that must have a value, as in `<% if $Brand %>`.
     *   A module that isn't installed doesn't have it, so its block is skipped.
     *
     * A module adds its block with its own settings file. A site changes a value (`sort: 5`), or leaves a block out
     * with false. What the customer fills in isn't a block: that goes into core's form (updateAddProductForm).
     *
     * @var array<string, array{place: string, sort?: int, template: string, when?: string}|false|null>
     */
    private static array $blocks = [
        // silvershop-suite/brands
        'brand' => [
            'place' => 'above-title',
            'sort' => 10,
            'when' => 'Brand',
            'template' => 'SilverShop/Storefront/Product/ProductBrand',
        ],
        // silvershop-suite/reviews
        'rating' => [
            'place' => 'below-title',
            'sort' => 10,
            'when' => 'SilverShopRating',
            'template' => 'SilverShop/Storefront/Product/ProductRating',
        ],
        // silvershop/discounts, with its specific prices
        'sale' => [
            'place' => 'below-price',
            'sort' => 10,
            'template' => 'SilverShop/Storefront/Product/ProductSale',
        ],
        // silvershop-suite/product-bundles
        'bundle-price' => [
            'place' => 'below-price',
            'sort' => 20,
            'when' => 'SilverShopProductBundle',
            'template' => 'SilverShop/Storefront/Product/ProductBundlePrice',
        ],
        // silvershop-suite/stock-alerts
        'back-in-stock' => [
            'place' => 'below-button',
            'sort' => 5,
            'when' => 'SilverShopProductAlert',
            'template' => 'SilverShop/Storefront/Product/ProductAlert',
        ],
        // silvershop-suite/product-status
        'made-to-order' => [
            'place' => 'below-button',
            'sort' => 10,
            'template' => 'SilverShop/Storefront/Product/ProductFact',
        ],
        // silvershop/stock
        'low-stock' => [
            'place' => 'below-button',
            'sort' => 20,
            'template' => 'SilverShop/Storefront/Product/ProductFact',
        ],
        // silvershop-suite/shippability
        'pickup-only' => [
            'place' => 'below-button',
            'sort' => 30,
            'template' => 'SilverShop/Storefront/Product/ProductFact',
        ],
        // silvershop-suite/downloads
        'digital' => [
            'place' => 'below-button',
            'sort' => 40,
            'template' => 'SilverShop/Storefront/Product/ProductFact',
        ],
        // silvershop-suite/wishlist, with its own button
        'wishlist' => [
            'place' => 'below-button',
            'sort' => 50,
            'when' => 'WishlistEnabled',
            'template' => 'SilverShop/Storefront/Product/ProductWishlist',
        ],
        // silvershop/comparison, with the compare part on
        'compare' => [
            'place' => 'below-button',
            'sort' => 55,
            'when' => 'SilverShopCompareAddLink',
            'template' => 'SilverShop/Storefront/Compare/CompareButton',
        ],
        // silvershop-suite/colors, for a product without colours to choose from
        'colours' => [
            'place' => 'below-button',
            'sort' => 60,
            'when' => 'Colours',
            'template' => 'SilverShop/Storefront/Product/ProductColours',
        ],
        // silvershop-suite/usp
        'selling-points' => [
            'place' => 'below-button',
            'sort' => 70,
            'template' => 'SilverShop/Storefront/Product/ProductSellingPoints',
        ],
        // The product's own text
        'description' => [
            'place' => 'sections',
            'sort' => 10,
            'template' => 'SilverShop/Storefront/Product/ProductDescription',
        ],
        // silvershop-suite/product-bundles
        'bundle' => [
            'place' => 'sections',
            'sort' => 20,
            'when' => 'SilverShopProductBundle',
            'template' => 'SilverShop/Storefront/Product/ProductBundle',
        ],
        // silvershop-suite/food-information
        'food' => [
            'place' => 'sections',
            'sort' => 30,
            'template' => 'SilverShop/Storefront/Product/ProductFood',
        ],
        // silvershop-suite/related-products
        'up-sells' => [
            'place' => 'sections',
            'sort' => 40,
            'when' => 'UpSells',
            'template' => 'SilverShop/Storefront/Product/ProductUpSells',
        ],
        // silvershop-suite/reviews, with its own list, forms and questions
        'reviews' => [
            'place' => 'sections',
            'sort' => 50,
            'template' => 'SilverShop/Storefront/Product/ProductReviews',
        ],
        // silvershop-suite/related-products
        'related' => [
            'place' => 'sections',
            'sort' => 60,
            'when' => 'RelatedItems',
            'template' => 'SilverShop/Storefront/Product/ProductRelated',
        ],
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
