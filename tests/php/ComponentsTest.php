<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests;

use SilverShop\StorefrontComponents\Extension\ComponentsRequirements;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\View\Requirements;

class ComponentsTest extends SapphireTest
{
    protected $usesDatabase = false;

    protected function setUp(): void
    {
        parent::setUp();
        Requirements::clear();
    }

    public function testModuleExists(): void
    {
        $this->assertTrue(ComponentsTemplateGlobals::moduleExists('silverstripe/framework'));
        $this->assertFalse(ComponentsTemplateGlobals::moduleExists('silvershop-suite/does-not-exist'));
        $this->assertFalse(ComponentsTemplateGlobals::moduleExists(''));
    }

    public function testComponentsCssIsLoaded(): void
    {
        $this->runExtension();
        $this->assertTrue($this->componentsCssLoaded());
    }

    public function testComponentsCssCanBeTurnedOff(): void
    {
        Config::modify()->set(ContentController::class, 'inject_components_css', false);
        $this->runExtension();
        $this->assertFalse($this->componentsCssLoaded());
    }

    public function testBuiltStylesheetIsShipped(): void
    {
        $this->assertFileExists(dirname(__DIR__, 2) . '/client/dist/components.css');
    }

    private function runExtension(): void
    {
        $extension = new ComponentsRequirements();
        $extension->setOwner(ContentController::create());
        $extension->onAfterInit();
    }

    private function componentsCssLoaded(): bool
    {
        foreach (array_keys(Requirements::backend()->getCSS()) as $path) {
            if (str_ends_with((string) $path, 'client/dist/components.css')) {
                return true;
            }
        }
        return false;
    }
}
