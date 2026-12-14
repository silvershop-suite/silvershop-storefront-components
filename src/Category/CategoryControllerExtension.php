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
use SilverStripe\Control\Controller;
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
     * The page's title in the site's templates (`$Title`, often in the `<title>` tag): from page 2 on it says which
     * page, so the browser tab, history and search results tell the pages apart. The heading on the page stays the
     * category's own title ({@see self::SilverShopCategory()}'s Heading). Page 1 is the category's title as it is.
     */
    public function Title(): string
    {
        $owner = $this->getOwner();
        $title = (string) $owner->data()->getTitle();

        return CategoryPart::isEnabled() ? $this->paged($title) : $title;
    }

    /**
     * The same for a site whose templates use `$MetaTitle` (a module that adds one to pages): null when the category
     * has none, so such templates fall back to the title.
     */
    public function MetaTitle(): ?string
    {
        $record = $this->getOwner()->data();
        $own = $record->hasField('MetaTitle') ? trim((string) $record->getField('MetaTitle')) : '';
        if (!CategoryPart::isEnabled()) {
            return $own === '' ? null : $own;
        }
        $page = $this->pageNumber();

        return $own === '' && $page < 2 ? null : $this->paged($own === '' ? (string) $record->getTitle() : $own);
    }

    private function paged(string $title): string
    {
        $page = $this->pageNumber();

        return $page < 2 ? $title : _t(
            'SilverShop\\Storefront.CategoryPageTitle',
            '{title} – page {page}',
            ['title' => $title, 'page' => $page]
        );
    }

    private function pageNumber(): int
    {
        $list = $this->getOwner()->Products();

        return $list instanceof PaginatedList ? (int) $list->CurrentPage() : 1;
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
        $list = $owner->Products();
        $sorts = $this->sortOptions();
        $sort = (string) $sorts->find('IsCurrent', true)?->Name;
        $query = $this->query($list->getPaginationGetVar(), $sort);
        $current = (int) $list->CurrentPage();
        $last = (int) $list->TotalPages();
        $parent = $owner->data()->Parent();

        return ArrayData::create([
            // The category's own title, also on page 2 and later (the page's Title says which page).
            'Heading' => (string) $owner->data()->getTitle(),
            // With what their cards need, asked once for all of them.
            'Products' => CardList::of($list),
            'Total' => $list->getTotalItems(),
            'Subcategories' => $this->subcategories(),
            'ParentCategory' => $parent instanceof ProductCategory ? $parent : null,
            'SortOptions' => $sorts,
            'SortFields' => $this->fields(array_diff_key($query, ['sort' => true])),
            'Pages' => $this->pages($list, $query),
            'PreviousLink' => $current > 1 ? $this->pageLink($list, $query, $current - 1) : '',
            'NextLink' => $current < $last ? $this->pageLink($list, $query, $current + 1) : '',
            'FirstPageLink' => $this->link($query),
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

    /**
     * The first, the current and the last page with their neighbours; a null Link is a gap.
     *
     * @param array<string, mixed> $query
     * @return ArrayList<ArrayData>
     */
    private function pages(PaginatedList $list, array $query): ArrayList
    {
        $current = (int) $list->CurrentPage();
        $last = (int) $list->TotalPages();
        $pages = ArrayList::create();
        $previous = 0;
        foreach ($last > 1 ? range(1, $last) : [] as $number) {
            // A gap of one page is that page.
            $isShown = in_array($number, [1, $last], true) || abs($number - $current) <= 1
                || ($number === 2 && $current === 4) || ($number === $last - 1 && $current === $last - 3);
            if (!$isShown) {
                continue;
            }
            if ($number > $previous + 1) {
                $pages->push(ArrayData::create(['Number' => 0, 'Link' => null, 'IsCurrent' => false]));
            }
            $pages->push(ArrayData::create([
                'Number' => $number,
                'Link' => $this->pageLink($list, $query, $number),
                'IsCurrent' => $number === $current,
            ]));
            $previous = $number;
        }

        return $pages;
    }

    /**
     * @param array<string, mixed> $query
     */
    private function pageLink(PaginatedList $list, array $query, int $number): string
    {
        if ($number > 1) {
            $query[$list->getPaginationGetVar()] = ($number - 1) * $list->getPageLength();
        }

        return $this->link($query);
    }

    /**
     * The category's own address with these parameters.
     *
     * @param array<string, mixed> $query
     */
    private function link(array $query): string
    {
        return Controller::join_links(
            $this->getOwner()->data()->Link(),
            $query === [] ? null : '?' . http_build_query($query)
        );
    }

    /**
     * The parameters in the address that stay when the page or the order changes: not the page number itself, so a new
     * order starts at page 1.
     *
     * @return array<string, mixed>
     */
    private function query(string $pageVar, string $sort): array
    {
        $query = $this->getOwner()->getRequest()->getVars();
        unset($query['url'], $query['flush'], $query[$pageVar], $query['sort']);

        return $sort === '' ? $query : $query + ['sort' => $sort];
    }

    /**
     * The same parameters as fields for the sort form, also when one is a list (`brand[]`).
     *
     * @param array<string, mixed> $query
     * @return ArrayList<ArrayData>
     */
    private function fields(array $query): ArrayList
    {
        $fields = ArrayList::create();
        foreach ($query === [] ? [] : explode('&', http_build_query($query)) as $pair) {
            [$name, $value] = explode('=', $pair, 2) + [1 => ''];
            $fields->push(ArrayData::create(['Name' => urldecode($name), 'Value' => urldecode($value)]));
        }

        return $fields;
    }
}
