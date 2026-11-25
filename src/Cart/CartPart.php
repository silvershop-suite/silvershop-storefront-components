<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\SSViewer;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The cart part: cart page, side cart and header link. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that.
 */
class CartPart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * Theme set that carries the cart page template.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/cart';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet.
     */
    private static bool $css = true;

    /**
     * Load this part's script. Without it the cart still works, with full page loads.
     */
    private static bool $js = true;

    /**
     * Open the side cart after adding a product and from the header link. Needs the script.
     */
    private static bool $side_cart = true;

    /**
     * Let the customer switch to another variation of the same product in the cart.
     */
    private static bool $show_variation_field = false;

    /**
     * Let the customer add a comment per line in the cart.
     */
    private static bool $show_comment_field = false;

    /**
     * Order lines for shipping: while no shipping method is chosen, the cart shows a text instead of their amount.
     *
     * @var array<class-string|string>
     */
    private static array $shipping_modifiers = ['SilverShop\Shipping\ShippingFrameworkModifier'];

    /**
     * Text under the total: '' (none), 'included' or 'excluded'.
     */
    private static string $tax_note = '';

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
            'SilverShopCartPart' => 'templateSettings',
            'SilverShopCartCount' => 'itemCount',
            'SilverShopCartCountLabel' => 'itemCountLabel',
        ];
    }

    public static function itemCount(): int
    {
        return CartFragments::singleton()->count(ShoppingCart::curr());
    }

    public static function itemCountLabel(): string
    {
        return CartFragments::singleton()->countLabel(ShoppingCart::curr());
    }

    public static function templateSettings(): ArrayData
    {
        $config = static::config();

        return ArrayData::create([
            'SideCart' => (bool) $config->get('side_cart') && (bool) $config->get('js'),
            'ShowVariationField' => (bool) $config->get('show_variation_field'),
            'ShowCommentField' => (bool) $config->get('show_comment_field'),
            'TaxNote' => (string) $config->get('tax_note'),
        ]);
    }
}
