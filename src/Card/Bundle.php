<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Model\Order;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverStripe\Model\ModelData;

/**
 * What is in a bundle (silvershop-suite/product-bundles), what there is to choose, and what that costs. The module asks
 * its own price plus that of everything that is chosen; this works out the same for the card and the product page, from
 * the cheapest the customer can really order.
 *
 * @phpstan-type Part array{id: int, buyable: Product|Variation, quantity: int, price: float, isAvailable: bool,
 *     isSoldOut: bool}
 * @phpstan-type Choice array{title: string, minimum: int, maximum: int, items: array<int, Part>}
 */
final class Bundle
{
    /**
     * Names of the fields in the module's form.
     */
    private const EXTRAS = 'BundleExtras';

    private const GROUP = 'BundleGroup_';

    /**
     * @var \WeakMap<Product, self>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * @var array<int, Part>
     */
    private array $contents;

    /**
     * @var array<string, Choice> by field name
     */
    private array $choices = [];

    private function __construct(private readonly Product $product)
    {
        $this->contents = $this->describe($this->ask($product, 'RequiredItems'));
        foreach ($this->ask($product, 'ChoiceGroups') as $group) {
            $this->choices[self::GROUP . $group->ID] = [
                'title' => (string) $group->Title,
                'minimum' => (int) $group->MinChoices,
                'maximum' => (int) $group->MaxChoices,
                'items' => $this->describe($group->Items()),
            ];
        }
        $extras = $this->describe($this->ask($product, 'OptionalItems'));
        if ($extras !== []) {
            // After what has to be chosen.
            $this->choices[self::EXTRAS] = [
                'title' => _t('SilverShop\Storefront.BundleExtras', 'Optional extras'),
                'minimum' => 0,
                'maximum' => 0,
                'items' => $extras,
            ];
        }
    }

    /**
     * Null for a product that isn't a bundle, or a bundle with nothing in it.
     */
    public static function of(Product $product): ?self
    {
        if (!$product->hasMethod('RequiredItems') || !$product->hasMethod('ChoiceGroups')) {
            return null;
        }
        self::$products ??= new \WeakMap();
        $bundle = self::$products[$product] ??= new self($product);

        return $bundle->contents === [] && $bundle->choices === [] ? null : $bundle;
    }

    /**
     * What is always in it.
     *
     * @return array<int, Part>
     */
    public function contents(): array
    {
        return $this->contents;
    }

    /**
     * What there is to choose from, without empty groups.
     *
     * @return array<string, Choice> by field name
     */
    public function choices(): array
    {
        return array_filter($this->choices, static fn (array $choice): bool => $choice['items'] !== []);
    }

    /**
     * The price with these choices, the way the cart adds it up. What still has to be chosen counts with the cheapest
     * there is of it, without what is sold out (unless that leaves too little, then the bundle is sold out as well);
     * `highest` is with the dearest, as many as may be chosen. Extras only count when they are chosen. `separately` is
     * what the same products cost one by one: null when that isn't more, or when it isn't clear yet which they are.
     *
     * @param array<string, mixed> $chosen IDs by field name, as the form sends them
     * @return array{price: float, highest: float, separately: float|null}
     */
    public function price(array $chosen = []): array
    {
        $lowest = 0.0;
        $highest = 0.0;
        foreach ($this->choices as $name => $choice) {
            $ids = array_map(intval(...), array_filter((array) ($chosen[$name] ?? []), is_numeric(...)));
            $picked = array_intersect_key($choice['items'], array_flip($ids));
            $sum = array_sum(array_column($picked, 'price'));
            $lowest += $sum;
            $highest += $sum;
            $missing = $choice['minimum'] - count($picked);
            if ($missing > 0) {
                $others = array_diff_key($choice['items'], $picked);
                $available = array_filter($others, static fn (array $part): bool => $part['isAvailable']);
                $left = array_column(count($available) < $missing ? $others : $available, 'price');
                sort($left);
                $lowest += array_sum(array_slice($left, 0, $missing));
                $room = $choice['maximum'] > 0 ? $choice['maximum'] - count($picked) : count($left);
                $highest += array_sum(array_slice(array_reverse($left), 0, $room));
            }
        }
        $own = $this->product->sellingPrice();
        $separately = $this->hasSavings() && $this->round($lowest) === $this->round($highest)
            ? (float) $this->ask($this->product, 'getComponentsPrice') + $lowest
            : null;

        return [
            'price' => $this->round($own + $lowest),
            'highest' => $this->round($own + $highest),
            'separately' => $separately === null ? null : $this->round($separately),
        ];
    }

    /**
     * Whether it is cheaper than its contents one by one. What is chosen costs the same either way.
     */
    public function hasSavings(): bool
    {
        return (bool) $this->ask($this->product, 'HasSavings');
    }

    /**
     * Whether every group has enough left to choose from. The module only looks at what is always in the bundle.
     */
    public function hasEnoughToChoose(): bool
    {
        foreach ($this->choices as $choice) {
            if ($this->count($choice['items'], 'isAvailable') < $choice['minimum']) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether stock is why it can't be bought: the bundle has no stock of its own, but its products have.
     */
    public function isSoldOut(): bool
    {
        $isSoldOut = false;
        foreach ($this->contents as $part) {
            if (!$part['isAvailable'] && !$part['isSoldOut']) {
                return false;
            }
            $isSoldOut = $isSoldOut || $part['isSoldOut'];
        }
        foreach ($this->choices as $choice) {
            $available = $this->count($choice['items'], 'isAvailable');
            if ($available + $this->count($choice['items'], 'isSoldOut') < $choice['minimum']) {
                return false;
            }
            $isSoldOut = $isSoldOut || $available < $choice['minimum'];
        }

        return $isSoldOut;
    }

    /**
     * @param iterable<ModelData>|null $items
     * @return array<int, Part>
     */
    private function describe(?iterable $items): array
    {
        $parts = [];
        foreach ($items ?? [] as $item) {
            $buyable = $this->ask($item, 'Buyable');
            if (!$buyable instanceof Product && !$buyable instanceof Variation) {
                continue;
            }
            $quantity = max(1, (int) $item->Quantity);
            $status = ProductStatus::of($buyable);
            // Two mugs can't be chosen when there is one left.
            $isAvailable = $status->canPurchase() && ($quantity === 1 || $buyable->canPurchase(null, $quantity));
            $parts[(int) $item->ID] = [
                'id' => (int) $item->ID,
                'buyable' => $buyable,
                'quantity' => $quantity,
                'price' => (float) $this->ask($item, 'getSubTotal'),
                'isAvailable' => $isAvailable,
                'isSoldOut' => !$isAvailable && ($status->canPurchase() || $status->isSoldOut()),
            ];
        }

        return $parts;
    }

    /**
     * @param array<int, Part> $parts
     */
    private function count(array $parts, string $key): int
    {
        return count(array_filter(array_column($parts, $key)));
    }

    private function round(float $amount): float
    {
        return round($amount, (int) Order::config()->get('rounding_precision'));
    }

    /**
     * What a method of the module answers: this package knows nothing of its classes.
     */
    private function ask(ModelData $object, string $method): mixed
    {
        return $object->hasMethod($method) ? $object->{$method}() : null;
    }
}
