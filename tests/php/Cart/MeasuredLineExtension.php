<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Cart;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for silvershop-suite/decimal-quantity: every line is sold by measure.
 */
class MeasuredLineExtension extends Extension implements TestOnly
{
    public function isDecimalLine(): bool
    {
        return true;
    }
}
