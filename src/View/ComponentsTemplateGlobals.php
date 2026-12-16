<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\View;

use SilverShop\Page\AccountPage;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Manifest\ModuleLoader;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * Template globals for the component templates. Every TemplateGlobalProvider is registered automatically.
 *
 * `$ModuleExists('vendor/module')` lets a template render an optional module's part (reviews, bundles,
 * shippability notices, ...) only when that module is installed: `<% include %>` of a template that doesn't
 * exist throws, so every include of another module's template sits inside such a check.
 *
 * `$SilverShopAccountLink` is the address of the customer's account, for a link in the site's own header.
 *
 * `$SilverShopContainerClass` is the class the site itself uses for the width of its pages ({@see $container_class}).
 */
class ComponentsTemplateGlobals implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * The site's own class for the width of a page, so the shop pages line up with its header and other pages. The
     * default is the usual name (Bootstrap, Tailwind). Without such a class, or when empty, the shop uses
     * `--silvershop-page-width`.
     */
    private static string $container_class = 'container';

    public static function get_template_global_variables(): array
    {
        return [
            'ModuleExists' => 'moduleExists',
            'SilverShopAccountLink' => 'accountLink',
            'SilverShopContainerClass' => 'containerClass',
        ];
    }

    public static function containerClass(): string
    {
        return (string) static::config()->get('container_class');
    }

    /**
     * Empty without an account page. Not core's AccountPage::find_link(): that fails when there is none.
     */
    public static function accountLink(): string
    {
        $page = AccountPage::get()->first();

        return $page ? (string) $page->Link() : '';
    }

    /**
     * True when the named Composer module (vendor/name) is installed.
     */
    public static function moduleExists(string $name): bool
    {
        if ($name === '') {
            return false;
        }

        try {
            return ModuleLoader::inst()->getManifest()->moduleExists($name);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
