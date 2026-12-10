<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Extension\ProductVariationsExtension;
use SilverShop\Model\Variation\AttributeType;
use SilverShop\Model\Variation\AttributeValue;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CourseDates;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Card\Stock;
use SilverShop\StorefrontComponents\Card\Swatches;
use SilverStripe\ORM\FieldType\DBCurrency;
use SilverStripe\ORM\FieldType\DBField;

/**
 * What there is to choose for a product with variations: its options (size, colour) with their values, and each
 * variation with the price it sells for and whether it is sold out. Goes through the variations once per product. The
 * dates of a course are variations too: one option, with a value per date.
 *
 * A variation is here when it can be bought or is sold out. One that isn't for sale, or that misses a value for one of
 * the options, can't be chosen.
 */
final class ProductChoices
{
    /**
     * The option of a course; the others have the ID of their type.
     */
    private const DATE = 0;

    /**
     * @var \WeakMap<Product, self>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * @var array<int, string> name by ID
     */
    private array $options = [];

    /**
     * @var array<int, array<int, string>> per option, name by ID
     */
    private array $values = [];

    /**
     * @var array<int, AttributeValue> by ID
     */
    private array $records = [];

    /**
     * @var array<string, array{variation: Variation, values: array<int, int>, price: float, isSoldOut: bool}>
     */
    private array $variations = [];

    /**
     * @var array<int, string>|null
     */
    private ?array $swatches = null;

    private function __construct(Product $product)
    {
        $dates = CourseDates::of($product);
        if ($dates !== null) {
            $this->addDates($product, $dates);

            return;
        }
        if (!$product->hasExtension(ProductVariationsExtension::class)) {
            return;
        }

        $types = [];
        foreach ($product->VariationAttributeTypes() as $type) {
            $types[(int) $type->ID] = $type;
        }
        $found = [];
        $used = [];
        // Core's own order: of two variations with the same values core sells the first.
        $variations = array_values(
            Variation::get()->filter('ProductID', $product->ID)->eagerLoad('AttributeValues', 'Image')->toArray()
        );
        ProductStatus::of($product)->setVariations($variations);
        foreach ($variations as $variation) {
            // The product is already here: without this each variation looks it up for its price.
            $variation->setComponent('Product', $product);
            if (!$this->isOffered($variation)) {
                continue;
            }
            $values = [];
            foreach ($variation->AttributeValues() as $value) {
                if (isset($types[(int) $value->TypeID])) {
                    $values[(int) $value->TypeID] = $value;
                }
            }
            $used += $values;
            $found[] = [$variation, $values];
        }

        $this->options = array_map(
            static fn (AttributeType $type): string => (string) $type->Label,
            array_intersect_key($types, $used)
        );
        foreach ($found as [$variation, $values]) {
            $this->add($variation, $values);
        }
        $this->sort();
    }

    public static function of(Product $product): self
    {
        self::$products ??= new \WeakMap();

        return self::$products[$product] ??= new self($product);
    }

    public function exist(): bool
    {
        return $this->variations !== [];
    }

    public function areDates(): bool
    {
        return isset($this->options[self::DATE]);
    }

    /**
     * @return array<int, string> name by ID
     */
    public function options(): array
    {
        return $this->exist() ? $this->options : [];
    }

    /**
     * The name of an option in the form: core's, or that of the course form.
     */
    public function fieldName(int $option): string
    {
        return $option === self::DATE ? CourseDates::FIELD : sprintf('ProductAttributes[%d]', $option);
    }

    /**
     * What a variation is called: "M, Red".
     *
     * @param array<int, int> $values by option
     */
    public function nameOf(array $values): string
    {
        $names = [];
        foreach ($values as $option => $value) {
            $names[] = $this->values[$option][$value];
        }

        return implode(', ', $names);
    }

    /**
     * @return array<int, string> name by ID
     */
    public function values(int $option): array
    {
        return $this->values[$option] ?? [];
    }

    /**
     * The colours of the values that have one (silvershop-suite/colors), by the ID of the value.
     *
     * @return array<int, string>
     */
    public function swatches(): array
    {
        return $this->swatches ??= Swatches::of($this->records);
    }

    /**
     * @return list<array{variation: Variation, values: array<int, int>, price: float, isSoldOut: bool}>
     */
    public function variations(): array
    {
        return array_values($this->variations);
    }

    /**
     * The variation that is chosen at the start: only when every option has one value.
     */
    public function onlyVariation(): ?Variation
    {
        return count($this->variations) === 1 ? reset($this->variations)['variation'] : null;
    }

    /**
     * The value that is chosen at the start: only when there is no other.
     */
    public function onlyValue(int $option): ?int
    {
        $values = $this->values($option);

        return count($values) === 1 ? array_key_first($values) : null;
    }

    public function areSoldOut(): bool
    {
        return $this->exist() && !in_array(false, array_column($this->variations, 'isSoldOut'), true);
    }

    /**
     * Whether a value is sold out whatever else is chosen.
     */
    public function isValueSoldOut(int $option, int $value): bool
    {
        foreach ($this->variations as $row) {
            if ($row['values'][$option] === $value && !$row['isSoldOut']) {
                return false;
            }
        }

        return true;
    }

    public function lowestPrice(): float
    {
        return $this->exist() ? min(array_column($this->variations, 'price')) : 0.0;
    }

    public function highestPrice(): float
    {
        return $this->exist() ? max(array_column($this->variations, 'price')) : 0.0;
    }

    public function hasPriceRange(): bool
    {
        return $this->lowestPrice() !== $this->highestPrice();
    }

    /**
     * Whether a variation is on sale with its old price (see {@see ProductStatus::oldPrice()}).
     */
    public function hasOldPrices(): bool
    {
        foreach ($this->variations as $row) {
            if (ProductStatus::of($row['variation'])->oldPrice() !== null) {
                return true;
            }
        }

        return false;
    }

    public static function price(float $amount): DBCurrency
    {
        /** @var DBCurrency $price */
        $price = DBField::create_field('Currency', $amount);

        return $price;
    }

    /**
     * A price as plain text.
     */
    public static function plain(float $amount): string
    {
        return html_entity_decode(strip_tags(self::price($amount)->Nice()), ENT_QUOTES | ENT_HTML5);
    }

    /**
     * The values in the shop's order, and the variations in the order of their values.
     */
    private function sort(): void
    {
        $places = [];
        foreach (array_keys($this->values) as $option) {
            uksort($this->values[$option], fn (int $a, int $b): int
                => [(int) $this->records[$a]->Sort, $a] <=> [(int) $this->records[$b]->Sort, $b]);
            $places += array_flip(array_keys($this->values[$option]));
        }
        $place = static fn (array $row): array => array_map(
            static fn (int $value): int => $places[$value],
            array_values($row['values'])
        );
        uasort($this->variations, static fn (array $a, array $b): int => $place($a) <=> $place($b));
    }

    private function isOffered(Variation $variation): bool
    {
        return ProductStatus::of($variation)->canPurchase()
            || (Stock::isSoldOut($variation) && $variation->sellingPrice() > 0);
    }

    /**
     * @param list<Variation> $dates
     */
    private function addDates(Product $product, array $dates): void
    {
        foreach ($dates as $date) {
            $date->setComponent('Product', $product);
            if ($this->isOffered($date)) {
                $id = (int) $date->ID;
                $this->values[self::DATE][$id] = CourseDates::name($date);
                $this->addRow((string) $id, $date, [self::DATE => $id]);
            }
        }
        $this->options[self::DATE] = CourseDates::title();
    }

    /**
     * @param array<int, AttributeValue> $values by option
     */
    private function add(Variation $variation, array $values): void
    {
        $ids = [];
        foreach (array_keys($this->options) as $option) {
            if (!isset($values[$option])) {
                return;
            }
            $ids[$option] = (int) $values[$option]->ID;
        }
        $key = implode('-', $ids);
        if ($key === '' || isset($this->variations[$key])) {
            return;
        }

        foreach ($ids as $option => $id) {
            $this->values[$option][$id] = (string) $values[$option]->Value;
            $this->records[$id] = $values[$option];
        }
        $this->addRow($key, $variation, $ids);
    }

    /**
     * @param array<int, int> $values by option
     */
    private function addRow(string $key, Variation $variation, array $values): void
    {
        $this->variations[$key] = [
            'variation' => $variation,
            'values' => $values,
            'price' => $variation->sellingPrice(),
            'isSoldOut' => !ProductStatus::of($variation)->canPurchase(),
        ];
    }
}
