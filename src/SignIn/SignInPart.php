<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\SignIn;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\Security\Security;
use SilverStripe\View\SSViewer;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The sign-in part: signing in, a forgotten password, a new password and, with silvershop-suite/auth, creating an
 * account. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that. While
 * silverstripe/login-forms shows the sign-in pages in its own look, the part does nothing: silvershop-suite/auth turns
 * that off.
 */
class SignInPart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * Theme set that carries the page templates. Not the part's own folder: Silverstripe adds every `templates` folder
     * of a module to each site, and these are templates that no other module has, so they would replace a site's
     * sign-in pages with the part off as well.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/signin/pages';

    private const LOGIN_FORMS = 'SilverStripe\\LoginForms\\EnablerExtension';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet.
     */
    private static bool $css = true;

    /**
     * Load this part's script: the tabs on a small screen, the button that shows a password and its strength.
     */
    private static bool $js = true;

    /**
     * The promises under the sign-in page: only what is true for the shop, so those a shop makes itself are off.
     *
     * @var array<string, bool>
     */
    private static array $promises = [
        'encrypted' => true,
        'privacy' => false,
        'returns' => false,
        'help' => false,
    ];

    public static function get_template_global_variables(): array
    {
        return ['SilverShopSignInPromises' => 'promises'];
    }

    public static function isEnabled(): bool
    {
        if (class_exists(self::LOGIN_FORMS) && Security::has_extension(self::LOGIN_FORMS)) {
            return false;
        }
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }

    /**
     * Null without any.
     */
    public static function promises(): ?ArrayData
    {
        $promises = array_filter((array) static::config()->get('promises'));

        return $promises === [] ? null : ArrayData::create($promises);
    }
}
