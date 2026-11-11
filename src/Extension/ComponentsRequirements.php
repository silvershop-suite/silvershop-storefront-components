<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Extension;

use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Loads the shell-less baseline stylesheet (`client/dist/components.css`) on the frontend, so the suite's
 * shop pages are styled without the premium theme.
 *
 * The premium `silvershop-suite/storefront` theme compiles this same component layer into its own
 * `theme.css` (with Bootstrap + the 5 skins + the site shell), so it sets `inject_components_css = false`
 * (see the theme's config) to avoid loading the baseline twice. Lite / basic / headless keep it on, which
 * is how they get a styled checkout without the premium shell.
 *
 * @extends Extension<ContentController>
 */
class ComponentsRequirements extends Extension
{
    /**
     * Inject the baseline stylesheet. The premium theme turns this off (its theme.css already carries it).
     */
    private static bool $inject_components_css = true;

    public function onAfterInit(): void
    {
        if (!$this->owner->config()->get('inject_components_css')) {
            return;
        }

        Requirements::css('silvershop-suite/storefront-components:client/dist/components.css');
    }
}
