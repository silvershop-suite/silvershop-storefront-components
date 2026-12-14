<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\View\Blocks;

/**
 * The blocks in {@see ProductPart}'s list on one product page, see {@see Blocks}. Each is rendered once, in the scope
 * of the product page; `when` is asked of the page (its own methods) and else of the product.
 */
final class ProductBlocks
{
    /**
     * @var \WeakMap<ProductController, Blocks>|null
     */
    private static ?\WeakMap $pages = null;

    public static function of(ProductController $page): Blocks
    {
        self::$pages ??= new \WeakMap();

        return self::$pages[$page] ??= new Blocks(self::settings(), $page, [$page, $page->data()]);
    }

    /**
     * The list without the blocks that are left out, in order.
     *
     * @return array<string, array<string, mixed>> by name
     */
    public static function settings(): array
    {
        return Blocks::sorted(ProductPart::config()->get('blocks'));
    }

    public static function isTemplate(string $template): bool
    {
        return Blocks::isTemplate($template);
    }
}
