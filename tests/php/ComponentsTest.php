<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests;

use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Dev\SapphireTest;

class ComponentsTest extends SapphireTest
{
    protected $usesDatabase = false;

    public function testModuleExists(): void
    {
        $this->assertTrue(ComponentsTemplateGlobals::moduleExists('silverstripe/framework'));
        $this->assertFalse(ComponentsTemplateGlobals::moduleExists('silvershop-suite/does-not-exist'));
        $this->assertFalse(ComponentsTemplateGlobals::moduleExists(''));
    }

    /**
     * A part is off until a site turns it on, so the package itself may not replace a page or style the site.
     */
    public function testThePackageItselfChangesNoPage(): void
    {
        $root = dirname(__DIR__, 2);
        $folders = array_map('basename', (array) glob($root . '/templates/SilverShop/*'));
        $this->assertSame(['StorefrontComponents'], $folders);
        $this->assertDirectoryDoesNotExist($root . '/client');
    }
}
