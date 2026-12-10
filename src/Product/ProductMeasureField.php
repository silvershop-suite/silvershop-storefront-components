<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\StorefrontComponents\Card\Measure;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\TextField;

/**
 * How much, for a product sold by measure, in the place of the quantity. A text field: a number field drops the comma
 * in a browser that is set to English, and "1,5" becomes 15. The script checks it too and has plus and minus for it.
 */
class ProductMeasureField extends TextField
{
    private Measure $measure;

    public function __construct(string $name, string $title, Measure $measure)
    {
        $this->measure = $measure;
        parent::__construct($name, $title, Measure::number($measure->start()));
        $this->setAttribute('inputmode', 'decimal')
            ->setAttribute('autocomplete', 'off')
            ->setAttribute(ProductFormExtension::UNIT, $measure->unit)
            ->setAttribute('data-silvershop-product-measure', (string) json_encode([
                'step' => $measure->step,
                'minimum' => $measure->minimum,
                'maximum' => $measure->maximum,
                'decimals' => $measure->decimals,
                'mark' => str_contains(Measure::number(0.5), ',') ? ',' : '.',
                'texts' => [
                    'wrong' => $measure->textWrong(),
                    'low' => $measure->textLow(),
                    'high' => $measure->textHigh(),
                    'step' => $measure->textStep(),
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $this->setDescription($measure->hint());
        $this->setCustomValidationMessage($measure->textWrong());
    }

    public function Type(): string
    {
        return 'measure text';
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $value = trim((string) $this->getValue());
        $error = $this->measure->error($this->measure->read($value));
        // Empty is what the required check is for.
        if ($value !== '' && $error !== '') {
            $result->addFieldError($this->getName(), $error);
        }

        return $result;
    }
}
