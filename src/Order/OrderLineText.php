<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\OrderItem;
use SilverShop\Model\Variation\Variation;
use SilverStripe\Core\Injector\Injectable;

/**
 * What there is to say about one product of an order, as plain lines of text. What an optional module adds is read
 * through its methods.
 */
class OrderLineText
{
    use Injectable;

    /**
     * Size and colour, what is in a bundle (silvershop-suite/product-bundles), an engraving
     * (silvershop-suite/personalisation), the quantity.
     *
     * @return list<string>
     */
    public function details(OrderItem $item): array
    {
        $details = [$this->subTitle($item)];
        foreach ($item->hasMethod('PersonalisationSummary') ? $item->PersonalisationSummary() : [] as $entry) {
            $value = (string) $entry->Value;
            // What the customer typed, exactly.
            $details[] = $entry->Label . ': ' . ($entry->Type === 'Text' ? '“' . $value . '”' : $value);
        }
        $details[] = $this->itemQuantity($item);

        return array_values(array_filter($details));
    }

    /**
     * Allergens and how to keep it (silvershop-suite/food-information).
     *
     * @return list<string>
     */
    public function food(OrderItem $item): array
    {
        $lines = [];
        foreach ($item->hasMethod('FoodInformationLines') ? $item->FoodInformationLines() : [] as $line) {
            $lines[] = (string) $line->Line;
        }

        return $lines;
    }

    /**
     * "Quantity: 2, €12.50 each", or "Quantity: 1.5 m, €8.00 / m" for what is sold by measure.
     */
    public function quantity(string $quantity, float $unitPrice, bool $isMeasured, string $unit): string
    {
        $price = OrderDetails::singleton()->money($unitPrice);
        $each = match (true) {
            $isMeasured => implode(' / ', array_filter([$price, $unit])),
            (int) $quantity > 1 => _t('SilverShop\\Storefront.CartUnitPrice', '{price} each', ['price' => $price]),
            default => '',
        };

        return implode(', ', array_filter([
            _t(
                'SilverShop\\Storefront.EmailQuantity',
                'Quantity: {quantity}',
                ['quantity' => trim($quantity . ' ' . $unit)]
            ),
            $each,
        ]));
    }

    private function itemQuantity(OrderItem $item): string
    {
        // silvershop-suite/decimal-quantity
        $isMeasured = $item->hasMethod('isDecimalLine') && $item->isDecimalLine();

        return $this->quantity(
            $item->SilverShopQuantity(),
            (float) $item->UnitPrice(),
            $isMeasured,
            $isMeasured && $item->hasMethod('DecimalQuantityUnit') ? trim((string) $item->DecimalQuantityUnit()) : ''
        );
    }

    /**
     * "Size: M, Colour: blue" instead of core's "Size:M, Colour:blue".
     */
    private function subTitle(OrderItem $item): string
    {
        $text = trim(OrderRow::text($item->obj('SubTitle')));
        $variation = $item->hasMethod('ProductVariation') ? $item->ProductVariation() : null;
        if ($variation instanceof Variation && Variation::config()->get('title_separator') === ':') {
            foreach ($variation->AttributeValues() as $value) {
                $type = $value->Type();
                $label = $type->exists() ? $type->Label . ':' : '';
                if ($label !== '') {
                    $text = str_replace($label . $value->Value, $label . ' ' . $value->Value, $text);
                }
            }
        }

        return $text;
    }
}
