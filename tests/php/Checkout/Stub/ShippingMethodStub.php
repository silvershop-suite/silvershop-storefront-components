<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * Stands in for a silvershop/shipping method with an estimated rate (never written).
 */
class ShippingMethodStub extends DataObject implements TestOnly
{
    private static string $table_name = 'StorefrontComponents_ShippingMethodStub';

    private static array $db = [
        'Name' => 'Varchar',
        'Description' => 'Varchar',
    ];

    private float $estimate = 0;

    public function setEstimate(float $rate): static
    {
        $this->estimate = $rate;

        return $this;
    }

    public function getRate(): float
    {
        return $this->estimate;
    }
}
