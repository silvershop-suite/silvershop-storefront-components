<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Search;

use SilverShop\Page\ProductCategory;
use SilverShop\Search\SearchPageController;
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
 * The search page of silvershop-suite/search with this part: the module searches, counts and pages; this shows the
 * result as cards with the category part's sort list and page numbers, the filters as a form and what to do when
 * nothing was found.
 *
 * @extends Extension<SearchPageController&static>
 */
class SearchControllerExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * Per page: all controllers share one extension object.
     *
     * @var \WeakMap<SearchPageController, ArrayData>|null
     */
    private ?\WeakMap $searches = null;

    /**
     * The filter form sends a list per filter; the module reads a comma list. Before the module reads the address.
     */
    protected function onBeforeInit(): void
    {
        if (SearchPart::isEnabled()) {
            FilterRequest::normalise($this->getOwner()->getRequest());
        }
    }

    protected function onAfterInit(): void
    {
        if (!SearchPart::isEnabled()) {
            return;
        }

        if (SearchPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            if (CardPart::config()->get('css')) {
                Requirements::css(self::MODULE . 'parts/card/client/card.css');
            }
            // The list (number, sort list, page numbers, empty) is the category part's.
            Requirements::css(self::MODULE . 'parts/category/client/category.css');
            Requirements::css(self::MODULE . 'parts/search/client/search.css');
        }
        if (SearchPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/base/client/sticky.js', ['type' => 'module']);
            Requirements::javascript(self::MODULE . 'parts/search/client/search.js', ['type' => 'module']);
        }
    }

    /**
     * What the page shows, asked once: Query, Total, Products (this page's, with what their cards need), Filters (see
     * {@see Filters::describe()}), the list's SortOptions, SortFields, Pages, PreviousLink, NextLink and FirstPageLink
     * (the same names as the category page, so the category part's list templates show it), and for an empty result
     * AllLink and Categories.
     */
    public function SilverShopSearch(): ArrayData
    {
        $this->searches ??= new \WeakMap();

        return $this->searches[$this->getOwner()] ??= $this->describe();
    }

    private function describe(): ArrayData
    {
        $owner = $this->getOwner();
        $request = $owner->getRequest();
        $found = $this->found();
        $query = trim((string) $found->Query);
        $list = $found->Results instanceof PaginatedList ? $found->Results : PaginatedList::create(ArrayList::create());
        $sorts = $this->sortOptions($query !== '', $request->getVar('sort'));
        $sort = (string) $sorts->find('IsCurrent', true)?->Name;
        $links = new ListingLinks($owner->Link(), $list, $request->getVars(), $sort);
        $total = (int) $found->Total;

        return ArrayData::create([
            'Query' => $query,
            'Total' => $total,
            'CountLabel' => ListingLinks::countLabel($total, $query),
            // With what their cards need, asked once for all of them.
            'Products' => CardList::of($list),
            'Filters' => Filters::describe($found->Facets, $request, $owner->Link(), [], $sort),
            'SortOptions' => $sorts,
            'SortFields' => $links->sortFields(),
            'Pages' => $links->pages(),
            'PreviousLink' => $links->previousLink(),
            'NextLink' => $links->nextLink(),
            'FirstPageLink' => $links->firstPageLink(),
            'AllLink' => $owner->Link(),
            'Categories' => $total === 0 ? $this->categories() : ArrayList::create(),
        ]);
    }

    /**
     * What the module's page put in the template: Query, Total, Results and Facets. Empty when the page wasn't made by
     * the module's own action.
     */
    private function found(): ArrayData
    {
        $customised = $this->getOwner()->getCustomisedObj();
        $data = $customised instanceof ModelDataCustomised ? $customised->getCustomisedModelData() : null;

        return ArrayData::create([
            'Query' => $data->Query ?? '',
            'Total' => $data->Total ?? 0,
            'Results' => $data->Results ?? null,
            'Facets' => $data->Facets ?? null,
        ]);
    }

    /**
     * The search's own order, then the options the backend knows.
     *
     * @return ArrayList<ArrayData>
     */
    private function sortOptions(bool $hasWords, mixed $current): ArrayList
    {
        $names = [];
        foreach ((array) SearchPart::config()->get('sort_options') as $name => $isOn) {
            $name = (string) $name;
            if ($isOn && !($name === 'title' && !$hasWords && SearchPart::isSortedByName())) {
                $names[] = $name;
            }
        }
        $current = is_string($current) && in_array($current, $names, true) ? $current : '';
        $options = ArrayList::create();
        foreach (['', ...$names] as $name) {
            $options->push(ArrayData::create([
                'Name' => $name,
                'Title' => SearchPart::sortLabel($name, $hasWords),
                'IsCurrent' => $name === $current,
            ]));
        }

        return $options;
    }

    /**
     * The shop's main categories, as a next step when nothing was found: the categories at the top of the shop, or
     * those just under it when the shop has one category at the top.
     *
     * @return ArrayList<ProductCategory>
     */
    private function categories(): ArrayList
    {
        $limit = (int) SearchPart::config()->get('empty_categories');
        if ($limit < 1) {
            return ArrayList::create();
        }
        $all = ProductCategory::get()->column('ID');
        $top = $this->visible(ProductCategory::get()->exclude('ParentID', $all ?: [-1]), $limit);
        if (count($top) === 1) {
            $top = $this->visible(ProductCategory::get()->filter('ParentID', $top[0]->ID), $limit) ?: $top;
        }

        return ArrayList::create($top);
    }

    /**
     * The first categories of a list that are in menus and that the visitor may see.
     *
     * @return list<ProductCategory>
     */
    private function visible(DataList $categories, int $limit): array
    {
        $visible = [];
        foreach ($categories->filter('ShowInMenus', true) as $category) {
            if ($category instanceof ProductCategory && $category->canView()) {
                $visible[] = $category;
            }
            if (count($visible) === $limit) {
                break;
            }
        }

        return $visible;
    }
}
