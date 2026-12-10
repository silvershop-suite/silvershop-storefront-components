<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for silvershop-suite/colors on the values of an option: a colour by the name of the value.
 */
class SwatchStub extends Extension implements TestOnly
{
    /**
     * @var array<string, string>
     */
    public static array $colours = [];

    public function getSwatch(): ?string
    {
        return self::$colours[$this->getOwner()->Value] ?? null;
    }
}
