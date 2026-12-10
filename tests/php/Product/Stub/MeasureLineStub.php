<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * The exact amount on a cart line, as silvershop-suite/decimal-quantity keeps it.
 */
class MeasureLineStub extends Extension implements TestOnly
{
    private static array $db = [
        'QuantityDecimal' => 'Decimal(12,4)',
    ];

    public function isDecimalLine(): bool
    {
        return (float) $this->getOwner()->getField('QuantityDecimal') > 0;
    }

    public function getQuantity(): float|int
    {
        return (float) $this->getOwner()->getField('QuantityDecimal') ?: (int) $this->getOwner()->getField('Quantity');
    }
}
