<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Brands;

use SilverShop\Brands\Brand;
use SilverShop\Brands\BrandsPage;
use SilverShop\Brands\BrandsPageController;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CardList;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverShop\StorefrontComponents\Category\ListingLinks;
use SilverStripe\Core\Extension;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\Model\ModelDataCustomised;
use SilverStripe\ORM\DataList;
use SilverStripe\View\Requirements;

/**
 * The pages of silvershop-suite/brands with this part: the brands in groups by their first letter, with the number of
 * products asked once for all of them, and one brand's products as the category part's list.
 *
 * @extends Extension<BrandsPageController&static>
 */
class BrandsControllerExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * The group of the brands that don't start with a letter.
     */
    private const OTHER = '#';

    /**
     * Per page: all controllers share one extension object.
     *
     * @var \WeakMap<BrandsPageController, ArrayData>|null
     */
    private ?\WeakMap $overviews = null;

    protected function onAfterInit(): void
    {
        if (!BrandsPart::isEnabled() || !BrandsPart::config()->get('css')) {
            return;
        }
        Requirements::css(self::MODULE . 'parts/base/client/base.css');
        if (CardPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/card/client/card.css');
        }
        // A brand's products are the category part's list (number, page numbers).
        Requirements::css(self::MODULE . 'parts/category/client/category.css');
        Requirements::css(self::MODULE . 'parts/brands/client/brands.css');
    }

    /**
     * The page with all brands: Count, Featured (the brands that are featured), Groups (Letter, Anchor and Brands) and
     * Letters (Letter and the Link to its group, null without brands). A brand has Title, Initial, Link, Logo, Summary
     * and CountLabel ("7 products", empty without products).
     */
    public function SilverShopBrands(): ArrayData
    {
        $this->overviews ??= new \WeakMap();

        return $this->overviews[$this->getOwner()] ??= $this->describe();
    }

    /**
     * The page of one brand: Brand, Title, Initial and List, what the category part's list shows (Products, Total,
     * CountLabel, Pages, PreviousLink, NextLink and FirstPageLink). Null on the page with all brands.
     */
    public function SilverShopBrand(): ?ArrayData
    {
        $owner = $this->getOwner();
        $customised = $owner->getCustomisedObj();
        $found = $customised instanceof ModelDataCustomised ? $customised->getCustomisedModelData() : null;
        $brand = $found->Brand ?? null;
        $list = $found->Products ?? null;
        if (!$brand instanceof Brand || !$list instanceof PaginatedList) {
            return null;
        }
        $links = new ListingLinks($this->link($brand), $list, $owner->getRequest()->getVars());
        $total = (int) $list->getTotalItems();

        return ArrayData::create([
            'Brand' => $brand,
            'Title' => (string) $brand->Title,
            'Initial' => self::initial((string) $brand->Title),
            'List' => ArrayData::create([
                // With what their cards need, asked once for all of them.
                'Products' => CardList::of($list),
                'Total' => $total,
                'CountLabel' => ListingLinks::countLabel($total),
                'Pages' => $links->pages(),
                'PreviousLink' => $links->previousLink(),
                'NextLink' => $links->nextLink(),
                'FirstPageLink' => $links->firstPageLink(),
            ]),
        ]);
    }

    private function describe(): ArrayData
    {
        /** @var BrandsPage $page */
        $page = $this->getOwner()->data();
        $brands = $page->Brands()->sort('Title', 'ASC');
        if ($brands instanceof DataList) {
            $brands = $brands->eagerLoad('Logo');
        }
        $counts = $this->productCounts($brands->column('ID'));
        $featured = array_flip($page->FeaturedBrands()->column('ID'));
        $groups = [];
        $spotlight = ArrayList::create();
        foreach ($brands as $brand) {
            $row = $this->row($brand, $counts[(int) $brand->ID] ?? 0);
            $groups[self::letter((string) $brand->Title)][] = $row;
            if (isset($featured[$brand->ID])) {
                $spotlight->push($row);
            }
        }
        // The brands that don't start with a letter come last.
        uksort($groups, static fn (string $a, string $b): int => [$a === self::OTHER, $a] <=> [$b === self::OTHER, $b]);

        $letters = ArrayList::create();
        foreach ([...range('A', 'Z'), ...(isset($groups[self::OTHER]) ? [self::OTHER] : [])] as $letter) {
            $letters->push(ArrayData::create([
                'Letter' => $letter,
                'Link' => isset($groups[$letter]) ? '#' . self::anchor($letter) : null,
            ]));
        }
        $list = ArrayList::create();
        foreach ($groups as $letter => $rows) {
            $list->push(ArrayData::create([
                'Letter' => (string) $letter,
                'Anchor' => self::anchor((string) $letter),
                'Brands' => ArrayList::create($rows),
            ]));
        }

        return ArrayData::create([
            'Count' => $brands->count(),
            'Featured' => $spotlight,
            'Letters' => $letters,
            'Groups' => $list,
        ]);
    }

    private function row(Brand $brand, int $count): ArrayData
    {
        $words = _t(
            'SilverShop\\Storefront.BrandProductCount',
            '{count} product|{count} products',
            ['count' => $count]
        );

        return ArrayData::create([
            'Title' => (string) $brand->Title,
            'Initial' => self::initial((string) $brand->Title),
            'Link' => $this->link($brand),
            'Logo' => $brand->LogoID && $brand->Logo()->exists() ? $brand->Logo() : null,
            'Summary' => trim((string) $brand->dbObject('Description')?->Summary(18)),
            'CountLabel' => $count > 0 ? $words : '',
        ]);
    }

    /**
     * On this page, so without asking for the page per brand as Brand::Link() does.
     */
    private function link(Brand $brand): string
    {
        return (string) $this->getOwner()->data()->Link($brand->URLSegment);
    }

    /**
     * @param array<int|string, int|string> $ids of the brands
     * @return array<int, int> number of products by brand
     */
    private function productCounts(array $ids): array
    {
        return $ids === [] ? [] : array_count_values(
            array_map('intval', Product::get()->filter('BrandID', $ids)->column('BrandID'))
        );
    }

    /**
     * The letter a brand stands under: "É" under E, "3M" under "#".
     */
    private static function letter(string $title): string
    {
        $first = mb_strtoupper(mb_substr(trim($title), 0, 1));
        if (class_exists(\Normalizer::class)) {
            $first = substr((string) \Normalizer::normalize($first, \Normalizer::FORM_D), 0, 1);
        }

        return preg_match('/^[A-Z]$/', $first) === 1 ? $first : self::OTHER;
    }

    private static function initial(string $title): string
    {
        return mb_strtoupper(mb_substr(trim($title), 0, 1));
    }

    private static function anchor(string $letter): string
    {
        return 'silvershop-brands-' . ($letter === self::OTHER ? 'other' : strtolower($letter));
    }
}
