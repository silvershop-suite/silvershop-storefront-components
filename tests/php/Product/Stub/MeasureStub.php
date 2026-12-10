<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for silvershop-suite/decimal-quantity on products and variations, with the same rules for all that are sold
 * by measure.
 */
class MeasureStub extends Extension implements TestOnly
{
    /**
     * @var array{unit: string, precision: int, step: float, min: float, max: float|null}|null null: sold by the piece
     */
    public static ?array $rules = null;

    public function getDecimalQuantityRules(): object
    {
        return (object) ((self::$rules ?? []) + [
            'enabled' => self::$rules !== null,
            'unit' => '',
            'precision' => 2,
            'step' => 0.01,
            'min' => 0.01,
            'max' => null,
        ]);
    }
}
