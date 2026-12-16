<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Search;

use SilverShop\Page\ProductCategory;
use SilverShop\Search\Facet\FacetRegistry;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverShop\StorefrontComponents\Search\FilterRequest;
use SilverShop\StorefrontComponents\Search\SearchPart;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Config\Config;
use SilverStripe\View\SSViewer;

/**
 * The filters of silvershop-suite/search on the category page, and the address the filter form sends.
 */
class CategoryFiltersTest extends SearchTestCase
{
    public function testTheCategoryPageHasTheFiltersWithoutTheCategoryFilter(): void
    {
        $this->category('Cups', $this->shop);
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt'], 'Plate' => [5, 'Acme']]);

        $body = $this->body('shop');
        $this->assertSame(['Price', 'Maker'], array_keys($this->filters($body)));
        $this->assertStringContainsString('<form class="silvershop-filters__form" method="get" action="/shop"', $body);
        $this->assertStringContainsString('parts/search/client/search.css', $body);
        $this->assertStringContainsString('parts/search/client/search.js', $body);
        // The category part's own list and links stay as they are.
        $this->assertStringContainsString('toolbar__count"><strong>3</strong> products</p>', $body);
        $this->assertStringContainsString('silvershop-category-links__link" href="/shop/cups"', $body);
        $this->assertStringContainsString('parts/category/client/category.js', $body);

        Config::modify()->set(SearchPart::class, 'category_hide', []);
        $this->assertSame(['Category', 'Price', 'Maker'], array_keys($this->filters($this->body('shop'))));
    }

    public function testAFilterNarrowsAndSortAndPagesKeepIt(): void
    {
        Config::modify()->set(ProductCategory::class, 'page_length', 1);
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt'], 'Plate' => [5, 'Acme']]);

        $body = $this->body('shop?maker[]=Acme&sort=price-desc');
        $this->assertSame(['Blue mug'], $this->titles($body));
        $this->assertStringContainsString('toolbar__count"><strong>2</strong> products</p>', $body);
        $this->assertStringContainsString('href="/shop?maker=Acme&amp;sort=price-desc&amp;start=1"', $body);
        $this->assertSame(['/shop?sort=price-desc' => 'Remove filter: Maker: Acme'], $this->chips($body));
        preg_match('/<form class="silvershop-category-toolbar__sort".*?<label/s', $body, $form);
        $this->assertStringContainsString('<input type="hidden" name="maker" value="Acme">', $form[0]);
    }

    public function testFiltersWithoutAResult(): void
    {
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt']]);

        $body = $this->body('shop?maker=Acme&price=25-50');
        $this->assertStringContainsString('No products match these filters', $body);
        $this->assertStringContainsString('href="/shop" data-silvershop-listing-link>Clear the filters</a>', $body);
        $this->assertStringNotContainsString('No products here yet', $body);
        $this->assertCount(2, $this->chips($body));
        // The bar stays, with the button that opens the filters on a small screen.
        $this->assertStringContainsString('toolbar__count"><strong>0</strong> products</p>', $body);
        $this->assertStringContainsString('data-silvershop-filters-open>', $body);
    }

    public function testNothingToFilterLeavesThePageAsItWas(): void
    {
        $this->category('Cups', $this->shop);

        $body = $this->body('shop/cups');
        $this->assertStringContainsString('No products here yet', $body);
        $this->assertStringNotContainsString('silvershop-listing', $body);
        $this->assertStringNotContainsString('parts/search/client', $body);
    }

    public function testFiltersCanBeLeftOffTheCategoryPage(): void
    {
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt']]);
        Config::modify()->set(SearchPart::class, 'category_filters', false);

        $body = $this->body('shop');
        $this->assertStringNotContainsString('silvershop-filters', $body);
        $this->assertStringContainsString('<section class="silvershop-category__products"', $body);

        // Without the category part, the page is core's: no filters either.
        Config::modify()->set(SearchPart::class, 'category_filters', true);
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $this->assertFalse(CategoryPart::isEnabled());
        $this->assertStringNotContainsString('silvershop-filters', $this->body('shop'));
    }

    public function testAListFromTheFormBecomesTheModulesCommaList(): void
    {
        $request = new HTTPRequest('GET', 'shop', [
            'maker' => ['Acme', ' Bolt ', '', 'Acme'],
            'price' => [''],
            'colour' => ['red'],
            'q' => 'mug',
        ]);
        FilterRequest::normalise($request);
        $this->assertSame(['maker' => 'Acme,Bolt', 'colour' => ['red'], 'q' => 'mug'], $request->getVars());

        Config::modify()->set(FacetRegistry::class, 'facets', []);
        FilterRequest::reset();
        $request = new HTTPRequest('GET', 'shop', ['maker' => ['Acme']]);
        FilterRequest::normalise($request);
        $this->assertSame(['maker' => ['Acme']], $request->getVars());
    }
}
