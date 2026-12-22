<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for a module whose products aren't delivered, such as silvershop-suite/courses.
 */
class NothingToDeliverStub extends Extension implements TestOnly
{
    /**
     * @var array<int, string> titles of products
     */
    public static array $titles = [];

    public function updateNeedsDelivery(bool &$needed): void
    {
        if (in_array((string) $this->getOwner()->Product()?->Title, self::$titles, true)) {
            $needed = false;
        }
    }
}
