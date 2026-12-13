<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverStripe\Assets\Image;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Core\Resettable;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\Queries\SQLSelect;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\SSViewer;

/**
 * The photo shape of a product: the frame of its photos on the product page and on a product card ("Photo shape" in the
 * CMS, {@see PhotoShapeExtension}). The first one that is set wins:
 *
 * 1. the product's own;
 * 2. its category (the page it is in), or a category above that: the nearest one, up to the first page that isn't
 *    a category;
 * 3. the other categories it is also in (core's additional categories), each with the ones above it, in the order of
 *    the site tree;
 * 4. the shop's default, {@see ProductPart::$photo_shape}.
 *
 * Empty when none is: then the stylesheet decides (square, unless a theme sets --silvershop-photo-ratio).
 *
 * All categories are read once per request in one query, so a list of cards costs no query per card. Which products
 * are in other categories is asked once too, and only when a product has no shape of its own or from its category
 * while some category has one.
 */
final class PhotoShape implements Resettable
{
    /**
     * The ratio of a shape that keeps each photo's own.
     */
    public const AUTO = 'auto';

    /**
     * @var \WeakMap<Product, string>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * Per reading mode (draft or published): by ID, the parent, own shape and sort of every category.
     *
     * @var array<string, array<int, array{int, string, int}>>
     */
    private static array $categories = [];

    /**
     * Per reading mode: by ID, the shape a category gives its products.
     *
     * @var array<string, array<int, string>>
     */
    private static array $resolved = [];

    /**
     * Per reading mode: by product ID, the categories with a shape it is in besides its own, in the order of the tree.
     *
     * @var array<string, array<int, list<int>>>
     */
    private static array $others = [];

    /**
     * The shapes the shop offers, by name: the ratio of width to height ("4:5"), or "auto".
     *
     * @return array<string, string>
     */
    public static function shapes(): array
    {
        $shapes = [];
        foreach ((array) ProductPart::config()->get('photo_shapes') as $name => $ratio) {
            // The name goes into a class.
            if (
                is_string($name) && is_string($ratio) && preg_match('/^[a-z][a-z0-9-]*$/', $name) === 1
                && ($ratio === self::AUTO || self::parse($ratio) !== null)
            ) {
                $shapes[$name] = $ratio;
            }
        }

        return $shapes;
    }

    /**
     * The name if the shop offers that shape, else ''.
     */
    public static function valid(mixed $name): string
    {
        return is_string($name) && isset(self::shapes()[$name]) ? $name : '';
    }

    public static function of(Product $product): string
    {
        self::$products ??= new \WeakMap();

        return self::$products[$product] ??= self::valid($product->getField('PhotoShape'))
            ?: self::inherited($product)[0];
    }

    /**
     * What a product or category gets without a shape of its own, and from where: 'category' (also one of the other
     * categories of a product), 'default' (the shop's), or '' with the shape '' when there is none.
     *
     * @return array{string, string}
     */
    public static function inherited(Product|ProductCategory $page): array
    {
        $shape = self::fromCategory((int) $page->getField('ParentID'))
            ?: ($page instanceof Product ? self::fromOtherCategories((int) $page->ID) : '');
        if ($shape !== '') {
            return [$shape, 'category'];
        }
        $shape = self::valid(ProductPart::config()->get('photo_shape'));

        return [$shape, $shape === '' ? '' : 'default'];
    }

    /**
     * The shape a category gives its products: its own, or the nearest one above it. '' for none.
     */
    public static function ofCategory(ProductCategory $category): string
    {
        return self::fromCategory((int) $category->ID);
    }

    /**
     * Width and height of a shape; null for "auto". Without a shape: square.
     *
     * @return array{float, float}|null
     */
    public static function ratio(string $shape): ?array
    {
        $ratio = self::shapes()[$shape] ?? '1:1';

        return $ratio === self::AUTO ? null : self::parse($ratio);
    }

    /**
     * A photo cut to a shape by the server, so it fills the frame of the card: this wide and as high as the shape says,
     * or as high as the photo itself for "auto". Never larger than the photo. Null without one, or when its file is
     * missing.
     */
    public static function photo(?Image $image, string $shape, int $width): ?AssetContainer
    {
        if (!$image?->exists()) {
            return null;
        }
        $ratio = self::ratio($shape);

        return $ratio === null
            ? $image->ScaleMaxWidth($width)
            : $image->FillMax($width, (int) round($width * $ratio[1] / $ratio[0]));
    }

    /**
     * Whether the shop shows its products through a part that frames their photos (the product page or the category
     * page), so the setting does something. Also by the site's own themes: in the CMS those of the CMS are active.
     */
    public static function isInUse(): bool
    {
        $themes = [...SSViewer::get_themes(), ...(array) SSViewer::config()->get('themes')];
        foreach ([ProductPart::class, CategoryPart::class] as $part) {
            $enabled = $part::config()->get('enabled');
            if ($enabled ?? in_array($part::THEME, $themes, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The choices for the CMS, by name.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::shapes() as $name => $ratio) {
            $options[$name] = self::label($name);
        }

        return $options;
    }

    public static function label(string $shape): string
    {
        $ratio = self::shapes()[$shape] ?? '';

        return match ($shape) {
            'square' => _t('SilverShop\Storefront.PhotoShapeSquare', 'Square (1:1)'),
            'portrait' => _t('SilverShop\Storefront.PhotoShapePortrait', 'Portrait (4:5)'),
            'landscape' => _t('SilverShop\Storefront.PhotoShapeLandscape', 'Landscape (4:3)'),
            'natural' => _t('SilverShop\Storefront.PhotoShapeNatural', 'As uploaded'),
            // A site's own shape: its name in the site's language files.
            default => _t(
                ProductPart::class . '.PhotoShape_' . $shape,
                ucfirst($shape) . ($ratio === self::AUTO ? '' : ' (' . $ratio . ')')
            ),
        };
    }

    /**
     * Forget everything, after a change in the CMS (and between tests).
     */
    public static function reset(): void
    {
        self::$products = null;
        self::$categories = [];
        self::$resolved = [];
        self::$others = [];
    }

    /**
     * @return array{float, float}|null
     */
    private static function parse(string $ratio): ?array
    {
        if (preg_match('/^(\d+(?:\.\d+)?):(\d+(?:\.\d+)?)$/', $ratio, $matches) !== 1) {
            return null;
        }
        [, $width, $height] = $matches;

        return (float) $width > 0 && (float) $height > 0 ? [(float) $width, (float) $height] : null;
    }

    private static function fromCategory(int $id): string
    {
        $mode = self::mode();
        if (isset(self::$resolved[$mode][$id])) {
            return self::$resolved[$mode][$id];
        }
        $categories = self::categories();
        $path = [];
        $shape = '';
        // Up the tree, to the first page that isn't a category (and never round in a circle).
        while (isset($categories[$id]) && !isset($path[$id])) {
            if (isset(self::$resolved[$mode][$id])) {
                $shape = self::$resolved[$mode][$id];
                break;
            }
            $path[$id] = true;
            [$parent, $own] = $categories[$id];
            if ($own !== '') {
                $shape = $own;
                break;
            }
            $id = $parent;
        }
        foreach (array_keys($path) as $id) {
            self::$resolved[$mode][$id] = $shape;
        }

        return $shape;
    }

    private static function fromOtherCategories(int $productID): string
    {
        foreach (self::others()[$productID] ?? [] as $id) {
            $shape = self::fromCategory($id);
            if ($shape !== '') {
                return $shape;
            }
        }

        return '';
    }

    /**
     * @return array<int, array{int, string, int}>
     */
    private static function categories(): array
    {
        $mode = self::mode();
        if (!isset(self::$categories[$mode])) {
            $categories = [];
            // Only these columns, in the tables of the reading mode.
            $query = ProductCategory::get()->dataQuery()->getFinalisedQuery(['ParentID', 'Sort', 'PhotoShape']);
            foreach ($query->execute() as $row) {
                $categories[(int) $row['ID']] = [
                    (int) $row['ParentID'],
                    self::valid($row['PhotoShape'] ?? null),
                    (int) $row['Sort'],
                ];
            }
            self::$categories[$mode] = $categories;
        }

        return self::$categories[$mode];
    }

    /**
     * Which products are in a category with a shape besides their own: all of them at once, only when some category has
     * one.
     *
     * @return array<int, list<int>>
     */
    private static function others(): array
    {
        $mode = self::mode();
        if (isset(self::$others[$mode])) {
            return self::$others[$mode];
        }
        $categories = self::categories();
        $shaped = array_values(array_filter(
            array_keys($categories),
            static fn (int $id): bool => self::fromCategory($id) !== ''
        ));
        $others = [];
        if ($shaped !== []) {
            $relation = DataObject::getSchema()->manyManyComponent(Product::class, 'ProductCategories');
            $product = $relation['parentField'];
            $category = $relation['childField'];
            $rows = SQLSelect::create(
                [sprintf('"%s"', $product), sprintf('"%s"', $category)],
                sprintf('"%s"', $relation['join']),
                [sprintf('"%s" IN (%s)', $category, DB::placeholders($shaped)) => $shaped]
            )->execute();
            foreach ($rows as $row) {
                $others[(int) $row[$product]][] = (int) $row[$category];
            }
            // In the order of the tree: by their sort, then the oldest.
            foreach ($others as &$ids) {
                usort($ids, static fn (int $a, int $b): int => [$categories[$a][2], $a] <=> [$categories[$b][2], $b]);
            }
            unset($ids);
        }

        return self::$others[$mode] = $others;
    }

    private static function mode(): string
    {
        return class_exists(Versioned::class) ? (string) Versioned::get_reading_mode() : '';
    }
}
