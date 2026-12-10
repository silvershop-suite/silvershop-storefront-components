<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\ProductStatus;

/**
 * The facts of {@see ProductStatus} on the product page: what is true for the product when the page opens, and what
 * changes with the chosen variation. Each is the block of the same name in {@see ProductPart}'s list; one that is left
 * out there isn't looked up.
 */
final class ProductFacts
{
    private const TYPES = [
        ProductStatus::MADE_TO_ORDER,
        ProductStatus::LOW_STOCK,
        ProductStatus::SALE,
        ProductStatus::PICKUP_ONLY,
        ProductStatus::DIGITAL,
    ];

    /**
     * @var \WeakMap<Product, self>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * @var array<string, string> by type
     */
    private array $texts = [];

    /**
     * @var array<string, array<int, string>> per type that differs between variations, by the ID of the variation
     */
    private array $variations = [];

    private function __construct(Product $product)
    {
        $choices = ProductChoices::of($product);
        $variations = array_column($choices->variations(), 'variation');
        foreach (array_intersect(self::TYPES, array_keys(ProductBlocks::settings())) as $type) {
            $text = $this->text($choices->onlyVariation() ?? $product, $type);
            $this->texts[$type] = $text;
            $texts = [];
            foreach ($variations as $variation) {
                $texts[(int) $variation->ID] = $this->text($variation, $type);
            }
            if (array_diff($texts, [$text]) !== []) {
                $this->variations[$type] = $texts;
            }
        }
    }

    public static function of(Product $product): self
    {
        self::$products ??= new \WeakMap();

        return self::$products[$product] ??= new self($product);
    }

    /**
     * When the page opens. Empty: nothing to say (yet).
     */
    public function onOpening(string $type): string
    {
        return $this->texts[$type] ?? '';
    }

    public function dependsOnChoice(string $type): bool
    {
        return isset($this->variations[$type]);
    }

    /**
     * After the choice, only what depends on it.
     *
     * @return array<string, string> by type
     */
    public function ofVariation(Variation $variation): array
    {
        return array_filter(array_map(
            static fn (array $texts): string => $texts[(int) $variation->ID] ?? '',
            $this->variations
        ));
    }

    private function text(Product|Variation $buyable, string $type): string
    {
        return (string) ProductStatus::of($buyable)->fact($type)?->Text;
    }
}
