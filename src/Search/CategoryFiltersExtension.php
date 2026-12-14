<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Search;

use SilverShop\Page\ProductCategoryController;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverStripe\Core\Extension;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\Requirements;

/**
 * The filters of silvershop-suite/search on the category part's page. The module narrows the category's products by
 * the address itself; this shows its filters as a form beside the list, and the active ones above it.
 *
 * @extends Extension<ProductCategoryController&static>
 */
class CategoryFiltersExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * Per page: all controllers share one extension object. False: no filters.
     *
     * @var \WeakMap<ProductCategoryController, ArrayData|false>|null
     */
    private ?\WeakMap $filters = null;

    public static function isEnabled(): bool
    {
        return SearchPart::isInstalled() && CategoryPart::isEnabled()
            && (bool) SearchPart::config()->get('category_filters');
    }

    /**
     * The filter form sends a list per filter; the module reads a comma list. Before the module reads the address.
     */
    protected function onBeforeInit(): void
    {
        if (static::isEnabled()) {
            FilterRequest::normalise($this->getOwner()->getRequest());
        }
    }

    protected function onAfterInit(): void
    {
        if (!$this->SilverShopFilters()) {
            return;
        }
        if (SearchPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/search/client/search.css');
        }
        if (SearchPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/search/client/search.js', ['type' => 'module']);
        }
    }

    /**
     * The filters of this category's products (see {@see Filters::describe()}), or null: without the search module,
     * with the part off, or with nothing to filter.
     */
    public function SilverShopFilters(): ?ArrayData
    {
        $owner = $this->getOwner();
        $this->filters ??= new \WeakMap();
        if (!isset($this->filters[$owner])) {
            $this->filters[$owner] = $this->describe() ?? false;
        }

        return $this->filters[$owner] ?: null;
    }

    private function describe(): ?ArrayData
    {
        $owner = $this->getOwner();
        if (!static::isEnabled() || !$owner->hasMethod('SearchFacets')) {
            return null;
        }

        $sort = $owner->hasMethod('SilverShopCategory')
            ? (string) $owner->SilverShopCategory()->SortOptions?->find('IsCurrent', true)?->Name
            : null;

        return Filters::describe(
            $owner->SearchFacets(),
            $owner->getRequest(),
            (string) $owner->data()->Link(),
            array_values(array_map('strval', (array) SearchPart::config()->get('category_hide'))),
            $sort
        );
    }
}
