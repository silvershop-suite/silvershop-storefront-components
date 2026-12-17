<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Compare;

use SilverShop\Comparison\Pagetypes\ProductComparisonPageController;
use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Loads the compare part's stylesheet and script on every page, for the buttons and the bar with the chosen products.
 * The script's settings hold nothing about the visitor, so the page can be cached.
 *
 * @extends Extension<ContentController&static>
 */
class CompareRequirements extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    protected function onAfterInit(): void
    {
        $comparison = ComparePart::comparison();
        if (!$comparison) {
            return;
        }
        if (ComparePart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/compare/client/compare.css');
        }
        if (ComparePart::config()->get('js')) {
            $settings = [
                'link' => $comparison->Link(),
                'labels' => [
                    'copied' => _t('SilverShop\Storefront.CompareLinkCopied', 'Link copied'),
                    'error' => _t('SilverShop\Storefront.CartError', 'Something went wrong. Please try again.'),
                ],
            ];
            Requirements::insertHeadTags(
                '<script type="application/json" id="silvershop-compare-settings">'
                . json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES)
                . '</script>',
                'silvershop-compare-settings'
            );
            Requirements::javascript(self::MODULE . 'parts/compare/client/compare.js', ['type' => 'module']);
            if ($this->getOwner() instanceof ProductComparisonPageController) {
                Requirements::javascript(self::MODULE . 'parts/base/client/sticky.js', ['type' => 'module']);
            }
        }
    }
}
