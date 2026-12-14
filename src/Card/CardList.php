<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Extension\ProductVariationsExtension;
use SilverShop\Model\Variation\AttributeValue;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverStripe\Core\Config\Config;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\Queries\SQLSelect;
use SilverStripe\ORM\RelationList;

/**
 * A list of product cards: what the cards need from the database, asked once for the whole list instead of once per
 * card. Their photos and variations, which are on sale, and from optional modules the brand (silvershop-suite/brands),
 * the number of reviews (silvershop-suite/reviews) and the colours (silvershop-suite/colors).
 *
 * A product that isn't in a list asks for each of these by itself, only when it is needed, so a list only makes things
 * faster and a product page asks nothing it doesn't show.
 *
 * @phpstan-type Colour array{Name: string, Swatch: string}
 */
final class CardList
{
    private const CARD_CACHE = 'SilverShop\CardCache\ProductCardCacheExtension';

    private const BRAND = 'brand';

    private const REVIEWS = 'reviews';

    private const COLOURS = 'colours';

    /**
     * What was found per product, by kind.
     *
     * @var \WeakMap<Product, array<string, mixed>>|null
     */
    private static ?\WeakMap $found = null;

    /**
     * @var \WeakMap<Product, true>|null
     */
    private static ?\WeakMap $listed = null;

    /**
     * The products of a list, with what their cards need. A list from the database is asked for with the photos.
     *
     * @param iterable<mixed>|null $products
     * @return ArrayList<Product>
     */
    public static function of(?iterable $products): ArrayList
    {
        if ($products instanceof PaginatedList && $products->getList() instanceof DataList) {
            $products = (clone $products)->setList(self::withRelations($products->getList()));
        } elseif ($products instanceof DataList) {
            $products = self::withRelations($products);
        }
        $list = [];
        foreach ($products ?? [] as $product) {
            if ($product instanceof Product) {
                $list[] = $product;
            }
        }
        self::prime($list);

        return ArrayList::create($list);
    }

    /**
     * Ask for all of these at once. Who was asked before isn't asked again.
     *
     * @param list<Product> $products
     */
    public static function prime(array $products): void
    {
        self::$listed ??= new \WeakMap();
        $new = [];
        foreach ($products as $product) {
            if (!isset(self::$listed[$product])) {
                self::$listed[$product] = true;
                $new[] = $product;
            }
        }
        if ($new === []) {
            return;
        }
        $variations = self::passVariations($new);
        ProductStatus::prime([...$new, ...$variations]);
        self::findBrands($new);
        self::countReviews($new);
        self::findColours($new);
        self::primeCardCache($new);
    }

    /**
     * The brand's name, or ''.
     */
    public static function brand(Product $product): string
    {
        return (string) self::get($product, self::BRAND, self::findBrands(...));
    }

    /**
     * The number of approved reviews; null without the reviews module, or when they are off.
     */
    public static function reviewCount(Product $product): ?int
    {
        $count = self::get($product, self::REVIEWS, self::countReviews(...));

        return is_int($count) ? $count : null;
    }

    /**
     * The colours to choose from (those of the variations), or else those the product is made of: Name and Swatch,
     * only those with a colour to draw, in the order of the values.
     *
     * @return list<Colour>
     */
    public static function colours(Product $product): array
    {
        $colours = self::get($product, self::COLOURS, self::findColours(...));

        return is_array($colours) ? $colours : [];
    }

    /**
     * Whether silvershop-suite/card-cache keeps the cards of this part: it is on, with this part's card as its
     * template.
     */
    public static function isCached(): bool
    {
        return class_exists(self::CARD_CACHE)
            && Config::inst()->get(self::CARD_CACHE, 'enabled')
            && Config::inst()->get(self::CARD_CACHE, 'card_template') === CardPart::TEMPLATE;
    }

    /**
     * @param callable(list<Product>): void $find
     */
    private static function get(Product $product, string $kind, callable $find): mixed
    {
        self::$found ??= new \WeakMap();
        if (!array_key_exists($kind, self::$found[$product] ?? [])) {
            $find([$product]);
        }

        return self::$found[$product][$kind] ?? null;
    }

    private static function set(Product $product, string $kind, mixed $value): void
    {
        self::$found ??= new \WeakMap();
        $found = self::$found[$product] ?? [];
        $found[$kind] = $value;
        self::$found[$product] = $found;
    }

    /**
     * The photos come with the products, in one query.
     *
     * @template T of DataObject
     * @param DataList<T> $list
     * @return DataList<T>
     */
    private static function withRelations(DataList $list): DataList
    {
        $hasImage = DataObject::getSchema()->hasOneComponent($list->dataClass(), 'Image');

        return $hasImage ? $list->eagerLoad('Image') : $list;
    }

    /**
     * The variations of all products in one query, passed on so the card doesn't ask for them again; core's own lists
     * of variations are left alone, modules filter them in many ways. Not those of a course: its dates are only those
     * to come.
     *
     * @param list<Product> $products
     * @return list<Variation>
     */
    private static function passVariations(array $products): array
    {
        $ask = [];
        foreach ($products as $product) {
            if (
                $product->hasExtension(ProductVariationsExtension::class)
                && $product->isInDB()
                && ProductStatus::of($product)->passedVariations() === null
                && CourseDates::of($product) === null
            ) {
                $ask[(int) $product->ID] = [];
            }
        }
        if ($ask === []) {
            return [];
        }
        $all = [];
        foreach (Variation::get()->filter('ProductID', array_keys($ask)) as $variation) {
            $ask[(int) $variation->ProductID][] = $variation;
            $all[] = $variation;
        }
        foreach ($products as $product) {
            $variations = $ask[(int) $product->ID] ?? null;
            if ($variations === null) {
                continue;
            }
            foreach ($variations as $variation) {
                // Without this each variation looks its product up again, for its price.
                $variation->setComponent('Product', $product);
            }
            ProductStatus::of($product)->setVariations($variations);
        }

        return $all;
    }

    /**
     * @param list<Product> $products
     */
    private static function findBrands(array $products): void
    {
        $class = DataObject::getSchema()->hasOneComponent(Product::class, 'Brand');
        $ids = [];
        foreach ($products as $product) {
            self::set($product, self::BRAND, '');
            if ($class) {
                $ids[(int) $product->getField('BrandID')][] = $product;
            } elseif ($product->hasMethod('Brand')) {
                // Something else than the module's relation: asked for each.
                self::set($product, self::BRAND, (string) $product->Brand()?->Title);
            }
        }
        unset($ids[0]);
        if (!$class || $ids === []) {
            return;
        }
        foreach (DataObject::get($class)->byIDs(array_keys($ids)) as $brand) {
            foreach ($ids[(int) $brand->ID] as $product) {
                self::set($product, self::BRAND, (string) $brand->getTitle());
            }
        }
    }

    /**
     * One query for each kind of product: the reviews belong to a product of a class.
     *
     * @param list<Product> $products
     */
    private static function countReviews(array $products): void
    {
        $groups = [];
        foreach ($products as $product) {
            $isOn = ($product->hasMethod('ApprovedReviews') || $product->hasMethod('RatingCount'))
                && (!$product->hasMethod('ReviewsEnabled') || $product->ReviewsEnabled());
            self::set($product, self::REVIEWS, $isOn ? 0 : null);
            if ($isOn && $product->isInDB()) {
                $groups[$product->ClassName][(int) $product->ID] = $product;
            }
        }
        foreach ($groups as $group) {
            $first = reset($group);
            $reviews = $first->hasMethod('ApprovedReviews') ? $first->ApprovedReviews() : null;
            if (!$reviews instanceof RelationList || !method_exists($reviews, 'getForeignKey')) {
                // Something else than the module's relation: asked for each.
                foreach ($group as $product) {
                    self::set($product, self::REVIEWS, (int) $product->RatingCount());
                }
                continue;
            }
            $counts = array_count_values(array_map(
                'intval',
                $reviews->forForeignID(array_keys($group))->column($reviews->getForeignKey())
            ));
            foreach ($group as $id => $product) {
                self::set($product, self::REVIEWS, $counts[$id] ?? 0);
            }
        }
    }

    /**
     * The colours of the variations (their values with a swatch), else the product's own colours. A few queries for
     * the whole list, none without colours.
     *
     * @param list<Product> $products
     */
    private static function findColours(array $products): void
    {
        $schema = DataObject::getSchema();
        $hasColours = (bool) $schema->manyManyComponent(Product::class, 'Colours');
        $hasSwatches = $hasColours || AttributeValue::singleton()->hasMethod('getSwatch');
        $values = [];
        $own = [];
        if ($hasSwatches) {
            $values = self::variationValues($products);
        }
        if ($hasColours) {
            $own = self::joined(Product::class, 'Colours', array_map(
                static fn (Product $product): int => (int) $product->ID,
                $products
            ));
        }
        $swatches = self::swatches(array_merge([], ...array_values($values), ...array_values($own)));

        foreach ($products as $product) {
            $id = (int) $product->ID;
            $colours = self::named($values[$id] ?? [], $swatches);
            if ($colours === []) {
                $colours = $hasColours ? self::named($own[$id] ?? [], $swatches) : self::ownColours($product);
            }
            self::set($product, self::COLOURS, $colours);
        }
    }

    /**
     * The values of the products' variations, by product: those that came along are known, the others are asked for
     * in one query.
     *
     * @param list<Product> $products
     * @return array<int, list<int>>
     */
    private static function variationValues(array $products): array
    {
        $productOf = [];
        $ask = [];
        foreach ($products as $product) {
            $variations = ProductStatus::of($product)->passedVariations();
            if ($variations === null) {
                if (
                    $product->hasExtension(ProductVariationsExtension::class)
                    && $product->isInDB()
                    && CourseDates::of($product) === null
                ) {
                    $ask[] = (int) $product->ID;
                }
                continue;
            }
            foreach ($variations as $variation) {
                $productOf[(int) $variation->ID] = (int) $product->ID;
            }
        }
        if ($ask !== []) {
            $map = Variation::get()->filter('ProductID', $ask)->map('ID', 'ProductID')->toArray();
            $productOf += array_map('intval', $map);
        }
        $values = [];
        foreach (self::joined(Variation::class, 'AttributeValues', array_keys($productOf)) as $variation => $ids) {
            foreach ($ids as $value) {
                $values[$productOf[$variation]][$value] = $value;
            }
        }

        return array_map('array_values', $values);
    }

    /**
     * Something else than the module's relation (a site's own), asked for each product.
     *
     * @return list<Colour>
     */
    private static function ownColours(Product $product): array
    {
        $colours = $product->hasMethod('Colours') ? $product->Colours() : null;
        if (!is_iterable($colours)) {
            return [];
        }
        $list = [];
        foreach ($colours as $colour) {
            $list[] = $colour;
        }
        $swatches = Swatches::of($list);
        $named = [];
        foreach ($list as $colour) {
            if (isset($swatches[(int) $colour->ID])) {
                $named[] = ['Name' => (string) $colour->Value, 'Swatch' => $swatches[(int) $colour->ID]];
            }
        }

        return $named;
    }

    /**
     * The IDs at the other end of a many_many relation, by the ID they belong to: one query.
     *
     * @param class-string<DataObject> $class
     * @param list<int> $ids
     * @return array<int, list<int>>
     */
    private static function joined(string $class, string $relation, array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        $component = DataObject::getSchema()->manyManyComponent($class, $relation);
        if ($ids === [] || !$component || !is_string($component['join'] ?? null)) {
            return [];
        }
        $parent = $component['parentField'];
        $child = $component['childField'];
        $table = class_exists($component['join'])
            ? DataObject::getSchema()->tableName($component['join'])
            : $component['join'];
        $rows = SQLSelect::create(
            [sprintf('"%s"', $parent), sprintf('"%s"', $child)],
            sprintf('"%s"', $table),
            [sprintf('"%s" IN (%s)', $parent, DB::placeholders($ids)) => $ids]
        )->execute();
        $joined = [];
        foreach ($rows as $row) {
            $joined[(int) $row[$parent]][] = (int) $row[$child];
        }

        return $joined;
    }

    /**
     * Name and colour of the values that have one: one query.
     *
     * @param list<int> $ids
     * @return array<int, Colour> by ID, in the values' own order
     */
    private static function swatches(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }
        $swatches = [];
        foreach (AttributeValue::get()->byIDs($ids) as $value) {
            $swatch = $value->hasMethod('getSwatch') ? (string) $value->getSwatch() : '';
            // It goes into the page as a drawing's colour, so nothing else than a colour.
            if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $swatch) === 1) {
                $swatches[(int) $value->ID] = ['Name' => (string) $value->Value, 'Swatch' => $swatch];
            }
        }

        return $swatches;
    }

    /**
     * @param list<int> $ids
     * @param array<int, Colour> $swatches
     * @return list<Colour>
     */
    private static function named(array $ids, array $swatches): array
    {
        return array_values(array_intersect_key($swatches, array_flip($ids)));
    }

    /**
     * The rows that silvershop-suite/card-cache keeps for these cards, in one query.
     *
     * @param list<Product> $products
     */
    private static function primeCardCache(array $products): void
    {
        if (count($products) > 1 && self::isCached()) {
            $class = self::CARD_CACHE;
            $class::primeProductCards(array_map(static fn (Product $product): int => (int) $product->ID, $products));
        }
    }
}
