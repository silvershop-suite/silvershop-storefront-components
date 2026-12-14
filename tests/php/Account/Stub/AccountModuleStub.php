<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Account\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * A module with a page of its own in the account, as silvershop-suite/wishlist and stock-alerts have.
 */
class AccountModuleStub extends Extension implements TestOnly
{
    private static array $allowed_actions = ['stubpage'];

    /**
     * @return array<string, string>
     */
    public function stubpage(): array
    {
        return ['StubText' => 'Three things saved'];
    }

    public function StubPageLink(): string
    {
        return (string) $this->getOwner()->Link('stubpage');
    }
}
