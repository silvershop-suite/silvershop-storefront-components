<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Page\CartPage;
use SilverShop\Page\CartPageController;
use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Loads the cart part's stylesheet and script when the part is on. The script's settings hold nothing about the
 * visitor, so the page can be cached.
 *
 * @extends Extension<ContentController&static>
 */
class CartRequirements extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    protected function onAfterInit(): void
    {
        if (!CartPart::isEnabled()) {
            return;
        }

        if (CartPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/cart/client/cart.css');
        }

        if (CartPart::config()->get('js')) {
            Requirements::insertHeadTags(
                '<script type="application/json" id="silvershop-cart-settings">' . $this->settings() . '</script>',
                'silvershop-cart-settings'
            );
            Requirements::javascript(self::MODULE . 'parts/cart/client/cart.js', ['type' => 'module']);
            if ($this->getOwner() instanceof CartPageController) {
                Requirements::javascript(self::MODULE . 'parts/base/client/sticky.js', ['type' => 'module']);
            }
        }
    }

    private function settings(): string
    {
        return (string) json_encode(
            [
                'fragments' => CartPage::find_link(false, 'fragments'),
                'cart' => CartPage::find_link(),
                'sideCart' => (bool) CartPart::config()->get('side_cart'),
                'labels' => [
                    'title' => _t('SilverShop\Storefront.YourCart', 'Your cart'),
                    'added' => _t('SilverShop\Storefront.CartAdded', '{title} has been added to your cart'),
                    'updated' => _t('SilverShop\Storefront.CartUpdated', 'Your cart has been updated'),
                    'loading' => _t('SilverShop\Storefront.CartLoading', 'Loading your cart'),
                    'error' => _t('SilverShop\Storefront.CartError', 'Something went wrong. Please try again.'),
                    // {minimum} is filled in by the script, per line
                    'minimum' => _t(
                        'SilverShop\Storefront.CartQuantityMinimum',
                        'Choose at least {minimum}. To take it out, use the {remove} button.',
                        ['minimum' => '{minimum}', 'remove' => _t('SilverShop\Generic.Remove', 'Remove')]
                    ),
                ],
            ],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES
        );
    }
}
