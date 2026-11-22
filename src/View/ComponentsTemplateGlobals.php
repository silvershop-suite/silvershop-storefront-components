<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\View;

use SilverStripe\Core\Manifest\ModuleLoader;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * Template globals for the component templates. Every TemplateGlobalProvider is registered automatically.
 *
 * `$ModuleExists('vendor/module')` lets a template render an optional module's part (reviews, bundles,
 * shippability notices, ...) only when that module is installed: `<% include %>` of a template that doesn't
 * exist throws, so every include of another module's template sits inside such a check.
 */
class ComponentsTemplateGlobals implements TemplateGlobalProvider
{
    public static function get_template_global_variables(): array
    {
        return [
            'ModuleExists' => 'moduleExists',
        ];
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
