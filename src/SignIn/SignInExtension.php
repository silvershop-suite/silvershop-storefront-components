<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\SignIn;

use SilverStripe\Control\Controller;
use SilverStripe\Core\Extension;
use SilverStripe\Security\CMSSecurity;
use SilverStripe\View\Requirements;

/**
 * The stylesheet and script of the sign-in part, on Silverstripe's sign-in pages and the page of silvershop-suite/auth
 * to create an account.
 *
 * @extends Extension<Controller&static>
 */
class SignInExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    protected function onAfterInit(): void
    {
        // Not in the window of the CMS that asks to sign in again.
        if ($this->getOwner() instanceof CMSSecurity || !SignInPart::isEnabled()) {
            return;
        }
        if (SignInPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/signin/client/signin.css');
        }
        if (SignInPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/signin/client/signin.js', ['type' => 'module']);
        }
    }
}
