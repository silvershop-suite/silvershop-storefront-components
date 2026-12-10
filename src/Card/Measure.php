<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\ORM\FieldType\ShopCurrency;
use SilverStripe\ORM\DataObject;

/**
 * How a product is sold by measure (silvershop-suite/decimal-quantity): per metre or kilo, in steps, from a minimum up
 * to a maximum. Reads an amount with a comma or a point, and says what is wrong with it: the module itself rounds it to
 * something that fits and takes "1,5" for 1.
 */
final class Measure
{
    private const PRECISION = 4;

    private function __construct(
        public readonly string $unit,
        public readonly float $step,
        public readonly float $minimum,
        public readonly ?float $maximum,
        public readonly int $decimals
    ) {
    }

    /**
     * Null for what is sold by the piece.
     */
    public static function of(DataObject $buyable): ?self
    {
        $rules = $buyable->hasMethod('getDecimalQuantityRules') ? $buyable->getDecimalQuantityRules() : null;
        if (!$rules?->enabled) {
            return null;
        }
        $step = (float) $rules->step ?: 10 ** -$rules->precision;
        // The module takes multiples of the step, also when its minimum isn't one.
        $minimum = round(ceil(round($rules->min / $step, self::PRECISION)) * $step, self::PRECISION);

        return new self(
            trim((string) $rules->unit),
            $step,
            max($step, $minimum),
            $rules->max === null ? null : (float) $rules->max,
            (int) $rules->precision
        );
    }

    /**
     * "1,5" and "1.5" are the same. Null when it isn't a number, or could be read in two ways: "1.000" is a thousand
     * for one customer and 1 for another, so it is only read when the product is sold in three decimals.
     */
    public function read(string $text): ?float
    {
        $text = str_replace(',', '.', (string) preg_replace('/\s/u', '', $text));
        $decimals = strlen((string) substr((string) strrchr($text, '.'), 1));

        return preg_match('/^(\d+\.?\d*|\.\d+)$/', $text) === 1 && $decimals <= $this->decimals ? (float) $text : null;
    }

    /**
     * What to start with: one metre or kilo when that can be ordered, else the closest to it.
     */
    public function start(): float
    {
        $start = max($this->minimum, round(max(1, round(1 / $this->step)) * $this->step, self::PRECISION));

        return $this->maximum !== null && $start > $this->maximum ? $this->minimum : $start;
    }

    /**
     * Why this amount can't be ordered, or nothing.
     */
    public function error(?float $amount): string
    {
        $steps = (float) $amount / $this->step;

        return match (true) {
            $amount === null => $this->textWrong(),
            $amount < $this->minimum => $this->textLow(),
            $this->maximum !== null && $amount > $this->maximum => $this->textHigh(),
            abs($steps - round($steps)) > 0.001 => $this->textStep(),
            default => '',
        };
    }

    public function textWrong(): string
    {
        return _t(
            'SilverShop\Storefront.MeasureWrong',
            'Fill in a number, like {amount}',
            ['amount' => self::number($this->start() + $this->step)]
        );
    }

    public function textLow(): string
    {
        return _t(
            'SilverShop\Storefront.ProductMinimumAmount',
            'At least {amount}',
            ['amount' => $this->text($this->minimum)]
        );
    }

    public function textHigh(): string
    {
        return $this->maximum === null ? '' : _t(
            'SilverShop\Storefront.MeasureMaximum',
            'At most {amount}',
            ['amount' => $this->text($this->maximum)]
        );
    }

    public function textStep(): string
    {
        return _t(
            'SilverShop\Storefront.MeasureStep',
            'In steps of {amount}',
            ['amount' => $this->text($this->step)]
        );
    }

    /**
     * What can be ordered, for under the field: "At least 0,5 m · At most 10 m · In steps of 0,25 m".
     */
    public function hint(): string
    {
        return implode(' · ', array_filter([
            $this->minimum > $this->step ? $this->textLow() : '',
            $this->textHigh(),
            // Steps as small as the amount can be written need no words.
            $this->step > 10 ** -$this->decimals ? $this->textStep() : '',
        ]));
    }

    /**
     * "1,5 m".
     */
    public function text(float $amount): string
    {
        return trim(self::number($amount) . ' ' . $this->unit);
    }

    /**
     * With the mark of the shop's prices (ShopCurrency), so "1,5" is beside "€18,50", on every page.
     */
    public static function number(float $amount): string
    {
        $number = number_format($amount, self::PRECISION, '.', '');

        return str_replace(
            '.',
            (string) ShopCurrency::config()->get('decimal_delimiter'),
            rtrim(rtrim($number, '0'), '.')
        );
    }
}
