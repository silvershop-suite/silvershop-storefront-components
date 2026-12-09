<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * The order fields silvershop-suite/gift-wrap and silvershop-suite/vat-compliance add.
 */
class OrderModulesStub extends Extension implements TestOnly
{
    private static array $db = [
        'IsGift' => 'Boolean',
        'GiftMessage' => 'Text',
        'VATNumber' => 'Varchar(32)',
    ];
}
