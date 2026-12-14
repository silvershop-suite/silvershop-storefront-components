<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card\Stub;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * Stands in for a brand of silvershop-suite/brands.
 *
 * @property string $Title
 */
class CardBrandStub extends DataObject implements TestOnly
{
    private static string $table_name = 'StorefrontTest_CardBrand';

    private static array $db = [
        'Title' => 'Varchar',
    ];
}
