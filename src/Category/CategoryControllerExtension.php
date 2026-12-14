<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Category;

use SilverShop\ListSorter\ListSorter;
use SilverShop\ListSorter\ListSorterOption;
use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverShop\Page\ProductCategoryController;
use SilverShop\StorefrontComponents\Card\CardList;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverStripe\Core\Extension;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\ORM\DataObject;
use SilverStripe\View\Requirements;

/**
 * The category page on core's own product list: one page of products with the number of products, sort list, page links
 * and subcategories. Core selects, sorts and pages; links keep every other parameter in the address (filters).
 *
 * @extends Extension<ProductCategoryController&static>
 */
class CategoryControllerExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * Per page: all controllers share one extension object.
     *
     * @var \WeakMap<ProductCategoryController, ArrayData>|null
     */
    private ?\WeakMap $categories = null;

    protected function onAfterInit(): void
    {
        if (!CategoryPart::isEnabled()) {
            return;
        }

        if (CategoryPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            if (CardPart::config()->get('css')) {
                Requirements::css(self::MODULE . 'parts/card/client/card.css');
            }
            Requirements::css(self::MODULE . 'parts/category/client/category.css');
        }
        if (CategoryPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/base/client/sticky.js', ['type' => 'module']);
            Requirements::javascript(self::MODULE . 'parts/category/client/category.js', ['type' => 'module']);
        }
    }

    /**
     * Our sort options instead of core's, whose names in the address differ per language.
     */
    protected function updateSorter(ListSorter $sorter): void
    {
        if (!CategoryPart::isEnabled()) {
            return;
        }

        $options = [];
        foreach ((array) CategoryPart::config()->get('sort_options') as $name => $sort) {
            if ($sort && !($name === 'name' && $this->isSortedByName()) && $this->canSort((string) $name, $sort)) {
                $option = ListSorterOption::create($this->sortLabel($name), $sort);
                $option->setID($name);
                $options[] = $option;
            }
        }
        $sorter->setSortOptions($options);
    }

    /**
     * What the page shows, asked once: Products (this page's), Total, Subcategories, ParentCategory, SortOptions and
     * SortFields, Pages with PreviousLink and NextLink, and FirstPageLink.
     */
    public function SilverShopCategory(): ArrayData
    {
        $this->categories ??= new \WeakMap();

        return $this->categories[$this->getOwner()] ??= $this->describe();
    }

    private function describe(): ArrayData
    {
        $owner = $this->getOwner();
        /** @var PaginatedList $list */
        $list = $owner->Products();
        $sorts = $this->sortOptions();
        $sort = (string) $sorts->find('IsCurrent', true)?->Name;
        $links = new ListingLinks($owner->data()->Link(), $list, $owner->getRequest()->getVars(), $sort);
        $parent = $owner->data()->Parent();

        return ArrayData::create([
            // With what their cards need, asked once for all of them.
            'Products' => CardList::of($list),
            'Total' => $list->getTotalItems(),
            'Subcategories' => $this->subcategories(),
            'ParentCategory' => $parent instanceof ProductCategory ? $parent : null,
            'SortOptions' => $sorts,
            'SortFields' => $links->sortFields(),
            'Pages' => $links->pages(),
            'PreviousLink' => $links->previousLink(),
            'NextLink' => $links->nextLink(),
            'FirstPageLink' => $links->firstPageLink(),
        ]);
    }

    /**
     * The shop's own order, and what the sorter offers.
     *
     * @return ArrayList<ArrayData>
     */
    private function sortOptions(): ArrayList
    {
        $options = ArrayList::create();
        $hasCurrent = false;
        foreach ($this->getOwner()->getSorter()->getSorts() as $option) {
            $isCurrent = (bool) $option->IsCurrent;
            $hasCurrent = $hasCurrent || $isCurrent;
            $options->push(ArrayData::create([
                'Name' => $option->getID(),
                'Title' => $option->getTitle(),
                'IsCurrent' => $isCurrent,
            ]));
        }
        $options->unshift(ArrayData::create([
            'Name' => '',
            'Title' => $this->sortLabel($this->isSortedByName() ? 'name' : ''),
            'IsCurrent' => !$hasCurrent,
        ]));

        return $options;
    }

    /**
     * Whether a product has what an order sorts by: "Best rated" needs the average that silvershop-suite/reviews keeps
     * on the product, and reviews that are on.
     *
     * @param array<string, string> $sort
     */
    private function canSort(string $name, array $sort): bool
    {
        $schema = DataObject::getSchema();
        foreach (array_keys($sort) as $field) {
            if (!$schema->fieldSpec(Product::class, (string) $field)) {
                return false;
            }
        }
        $product = Product::singleton();

        return $name !== 'rating' || !$product->hasMethod('ReviewsEnabled') || $product->ReviewsEnabled();
    }

    private function isSortedByName(): bool
    {
        $sort = Product::config()->get('default_sort');

        return is_string($sort) && preg_match('/^"?Title"?(\s+ASC)?$/i', trim($sort)) === 1;
    }

    private function sortLabel(string $name): string
    {
        return match ($name) {
            '' => _t('SilverShop\Storefront.SortRecommended', 'Recommended'),
            'name' => _t('SilverShop\Storefront.SortName', 'Name (A-Z)'),
            'newest' => _t('SilverShop\Storefront.SortNewest', 'Newest'),
            'price-asc' => _t('SilverShop\Storefront.SortPriceAsc', 'Price: low to high'),
            'price-desc' => _t('SilverShop\Storefront.SortPriceDesc', 'Price: high to low'),
            'rating' => _t('SilverShop\Storefront.SortRating', 'Best rated'),
            default => _t(CategoryPart::class . '.Sort_' . $name, $name),
        };
    }

    /**
     * The subcategories a visitor may see, without those hidden from menus.
     *
     * @return ArrayList<ProductCategory>
     */
    private function subcategories(): ArrayList
    {
        $categories = ArrayList::create();
        $page = $this->getOwner()->data();
        if (!$page instanceof ProductCategory) {
            return $categories;
        }
        foreach ($page->ChildCategories()->filter('ShowInMenus', true) as $category) {
            if ($category->canView()) {
                $categories->push($category);
            }
        }

        return $categories;
    }
}
