<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * A product with the code "download" only has files, as with silvershop-suite/downloads.
 */
class EmailProductStub extends Extension implements TestOnly
{
    public function isDigital(): bool
    {
        return $this->getOwner()->InternalItemID === 'download';
    }
}
