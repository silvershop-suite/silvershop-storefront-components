<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * One option of a product (size, colour), in the place and under the name of core's dropdown: buttons, or a list when
 * there are many values.
 */
class ProductChoiceField extends OptionsetField
{
    protected $fieldHolderTemplate = 'SilverShop/Storefront/Product/ProductChoice';

    /**
     * @var array<int, string> by value
     */
    private array $prices = [];

    /**
     * @var array<int, bool> by value
     */
    private array $soldOut = [];

    /**
     * @var array<int, string> by value
     */
    private array $swatches = [];

    private bool $isDate = false;

    /**
     * @param array<int, string> $prices by value
     */
    public function setPrices(array $prices): static
    {
        $this->prices = $prices;

        return $this;
    }

    /**
     * @param array<int, bool> $soldOut by value
     */
    public function setSoldOut(array $soldOut): static
    {
        $this->soldOut = $soldOut;

        return $this;
    }

    /**
     * @param array<int, string> $swatches by value
     */
    public function setSwatches(array $swatches): static
    {
        $this->swatches = $swatches;

        return $this;
    }

    public function setIsDate(bool $isDate): static
    {
        $this->isDate = $isDate;

        return $this;
    }

    /**
     * Whether the values are the dates of a course: long names, so each on a line of its own.
     */
    public function IsDate(): bool
    {
        return $this->isDate;
    }

    public function IsList(): bool
    {
        return count($this->getSource()) > (int) ProductPart::config()->get('max_buttons');
    }

    /**
     * Each value with its ID, Value, Title, Note ("Sold out", or the price when that depends on this option),
     * Swatch (a colour), IsSoldOut and IsChosen.
     *
     * @return ArrayList<ArrayData>
     */
    public function Choices(): ArrayList
    {
        $choices = ArrayList::create();
        foreach ($this->getSource() as $value => $title) {
            $isSoldOut = $this->soldOut[$value] ?? false;
            $choices->push(ArrayData::create([
                'ID' => $this->getOptionID((string) $value),
                'Value' => $value,
                'Title' => $title,
                'Note' => $isSoldOut
                    ? _t('SilverShop\Storefront.SoldOut', 'Sold out')
                    : ($this->prices[$value] ?? ''),
                'Swatch' => $this->swatches[$value] ?? '',
                'IsSoldOut' => $isSoldOut,
                'IsChosen' => (string) $value === (string) $this->getValue(),
            ]));
        }

        return $choices;
    }
}
