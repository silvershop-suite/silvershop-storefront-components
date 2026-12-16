<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Search;

use SilverShop\Search\Facet\FacetRegistry;
use SilverShop\Search\SearchPage;
use SilverShop\StorefrontComponents\Search\SearchPart;
use SilverStripe\Core\Config\Config;
use SilverStripe\View\SSViewer;

/**
 * The search page: what is found as cards, sort list, page numbers, filters, active filters and an empty result.
 */
class SearchPartTest extends SearchTestCase
{
    public function testFollowsTheThemes(): void
    {
        $this->assertTrue(SearchPart::isEnabled());
        SSViewer::set_themes(['$public', '$default']);
        $this->assertFalse(SearchPart::isEnabled());
        Config::modify()->set(SearchPart::class, 'enabled', true);
        $this->assertTrue(SearchPart::isEnabled());
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $this->products(['Blue mug' => [10, 'Acme']]);

        $body = $this->body('search?q=mug');
        $this->assertStringContainsString('Blue mug', $body);
        $this->assertStringNotContainsString('parts/search', $body);
        $this->assertStringNotContainsString('silvershop-listing', $body);
        $this->assertStringNotContainsString('silvershop-card-grid', $body);
    }

    public function testShowsWhatIsFoundAsCards(): void
    {
        $this->products(['Blue mug' => [10], 'Red mug' => [12], 'Plate' => [5]]);

        $body = $this->body('search?q=mug');
        $this->assertStringContainsString('<h1 class="silvershop-search__title">Search</h1>', $body);
        $this->assertStringContainsString('role="search" method="get" action="/search"', $body);
        $this->assertStringContainsString('name="q" value="mug"', $body);
        $this->assertSame(['Blue mug', 'Red mug'], $this->titles($body));
        $this->assertStringContainsString(
            '<p class="silvershop-category-toolbar__count"><strong>2</strong> results for “mug”</p>',
            $body
        );
        $this->assertStringContainsString('role="status" data-silvershop-listing-status', $body);
        foreach (['base/client/base.css', 'card/client/card.css', 'category/client/category.css'] as $file) {
            $this->assertStringContainsString('parts/' . $file, $body);
        }
        $this->assertStringContainsString('parts/search/client/search.css', $body);
        $this->assertStringContainsString('parts/search/client/search.js', $body);
        // The list's own script would load the page; this part's script takes the list over.
        $this->assertStringNotContainsString('parts/category/client/category.js', $body);
    }

    public function testWithoutWordsEveryProductShows(): void
    {
        $this->products(['Blue mug' => [10], 'Plate' => [5]]);

        $body = $this->body('search');
        $this->assertStringContainsString('<h1 class="silvershop-search__title">Search</h1>', $body);
        $this->assertSame(['Blue mug', 'Plate'], $this->titles($body));
    }

    public function testWordsAreShownAsText(): void
    {
        $this->products(['Blue mug' => [10]]);

        $body = $this->body('search?q=' . rawurlencode('<b>"mug</b>'));
        $this->assertStringNotContainsString('<b>', $body);
        $this->assertStringContainsString('&lt;b&gt;&quot;mug&lt;/b&gt;', $body);
    }

    public function testSorts(): void
    {
        $this->products(['Blue mug' => [10], 'Red mug' => [12], 'Big mug' => [8]]);

        $body = $this->body('search?q=mug&sort=price_desc');
        $this->assertSame(['Red mug', 'Blue mug', 'Big mug'], $this->titles($body));
        preg_match_all('/<option value="([^"]*)"( selected)?>([^<]+)</', $body, $matches);
        $this->assertSame(
            ['' => 'Best match', 'newest' => 'Newest', 'price_asc' => 'Price: low to high',
                'price_desc' => 'Price: high to low', 'title' => 'Name (A-Z)'],
            array_combine($matches[1], $matches[3])
        );
        $this->assertSame(['', '', '', ' selected', ''], $matches[2]);
        preg_match('/<form class="silvershop-category-toolbar__sort".*?<label/s', $body, $form);
        $this->assertStringContainsString('action="/search"', $form[0]);
        $this->assertStringContainsString('<input type="hidden" name="q" value="mug">', $form[0]);

        // Without words the search's own order is the shop's: by name, so that isn't offered twice.
        preg_match_all('/<option value="([^"]*)"[^>]*>([^<]+)</', $this->body('search'), $matches);
        $this->assertSame(['', 'newest', 'price_asc', 'price_desc'], $matches[1]);
        $this->assertSame('Name (A-Z)', $matches[2][0]);
    }

    public function testPagesKeepTheWordsTheFiltersAndTheOrder(): void
    {
        Config::modify()->set(SearchPage::class, 'products_per_page', 2);
        $this->products(['A mug' => [1], 'B mug' => [2], 'C mug' => [3], 'D mug' => [4], 'Plate' => [5]]);

        $body = $this->body('search?q=mug&price=0-25&sort=price_asc&start=2');
        $this->assertSame(['C mug', 'D mug'], $this->titles($body));
        preg_match_all('/<a class="silvershop-category-pages__link" href="([^"]+)"[^>]*>(\d+)</', $body, $matches);
        $this->assertSame(
            ['1' => '/search?q=mug&amp;price=0-25&amp;sort=price_asc',
                '2' => '/search?q=mug&amp;price=0-25&amp;sort=price_asc&amp;start=2'],
            array_combine($matches[2], $matches[1])
        );
        $this->assertStringContainsString('aria-label="Page 2" aria-current="page"', $body);
    }

    public function testFiltersAreAFormWithAGroupPerFilter(): void
    {
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt'], 'Plate' => [5, 'Acme']]);

        $body = $this->body('search');
        $filters = $this->filters($body);
        $this->assertSame(['Category', 'Price', 'Maker'], array_keys($filters));
        $this->assertSame(['Acme' => [2, false], 'Bolt' => [1, false]], $filters['Maker']);
        $this->assertSame(['shop' => [3, false]], $filters['Category']);
        $this->assertStringContainsString(
            '<form class="silvershop-filters__form" method="get" action="/search"',
            $body
        );
        $this->assertStringContainsString('name="maker[]" value="Acme"', $body);
        $this->assertStringContainsString('<span class="silvershop-ui-hidden-text"> (2 products)</span>', $body);
        // Closed: beside the list it is always open, on a small screen the script shows it in a panel, and without the
        // script one click opens it.
        $this->assertStringContainsString(
            '<details class="silvershop-filters" id="silvershop-filters" data-silvershop-filters '
            . 'data-silvershop-filters-scripted>',
            $body
        );
        $this->assertStringContainsString('data-silvershop-filters-open>', $body, 'the button that opens the panel');
        $this->assertMatchesRegularExpression('#<template[^>]*>\s*<dialog [^>]*data-silvershop-filters-panel>#', $body);
        // Each filter can be folded, and is open.
        $this->assertMatchesRegularExpression(
            '#<details class="silvershop-filter" id="silvershop-filter-maker" data-silvershop-filter="maker" open>\s*'
            . '<summary class="silvershop-filter__title">Maker #',
            $body
        );
        $this->assertStringContainsString('silvershop-filters__apply" type="submit">Show products</button>', $body);
        $this->assertStringNotContainsString('silvershop-active-filters', $body);
    }

    public function testAFilterNarrowsAndShowsAsActive(): void
    {
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt'], 'Plate' => [5, 'Acme']]);

        $body = $this->body('search?q=mug&maker=Acme');
        $this->assertSame(['Blue mug'], $this->titles($body));
        // Each filter is counted with the others applied, not with itself: Bolt stays to choose.
        $this->assertSame(['Acme' => [1, true], 'Bolt' => [1, false]], $this->filters($body)['Maker']);
        $this->assertSame(['/search?q=mug' => 'Remove filter: Maker: Acme'], $this->chips($body));
        $this->assertStringContainsString('<span class="silvershop-filters__chosen">1 selected</span>', $body);
        // The form carries the words along, not the filters it shows itself.
        preg_match('#<form class="silvershop-filters__form".*?</form>#s', $body, $form);
        $this->assertStringContainsString('<input type="hidden" name="q" value="mug">', $form[0]);
        $this->assertStringNotContainsString('type="hidden" name="maker"', $form[0]);
        $this->assertStringContainsString('silvershop-active-filters__clear" href="/search?q=mug"', $body);
    }

    public function testTheFormWorksWithoutAScript(): void
    {
        $this->products([
            'Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt'], 'Green mug' => [20, 'Corp'], 'Plate' => [5, 'Acme'],
        ]);

        $body = $this->body('search?q=mug&maker[]=Acme&maker[]=Bolt&maker[]=&sort=price_desc');
        $this->assertSame(['Red mug', 'Blue mug'], $this->titles($body));
        $this->assertSame(
            ['Acme' => [1, true], 'Bolt' => [1, true], 'Corp' => [1, false]],
            $this->filters($body)['Maker']
        );
        // The links have the module's short form, and keep the words and the order.
        $this->assertSame(
            [
                '/search?q=mug&maker=Bolt&sort=price_desc' => 'Remove filter: Maker: Acme',
                '/search?q=mug&maker=Acme&sort=price_desc' => 'Remove filter: Maker: Bolt',
            ],
            $this->chips($body)
        );
        $this->assertStringContainsString(
            '<a class="silvershop-ui-link silvershop-active-filters__clear" href="/search?q=mug&amp;sort=price_desc"',
            $body
        );
    }

    public function testAFilterThatIsNotThereDoesNotShow(): void
    {
        Config::modify()->merge(FacetRegistry::class, 'facets', ['maker' => null]);
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt']]);

        $body = $this->body('search?q=mug&maker[]=Acme');
        $this->assertArrayNotHasKey('Maker', $this->filters($body));
        // Not a filter of the module, so not narrowed and not touched.
        $this->assertSame(['Blue mug', 'Red mug'], $this->titles($body));
        $this->assertStringContainsString('name="maker[0]" value="Acme"', $body);

        // Without any filter there is no filter column.
        Config::modify()->set(FacetRegistry::class, 'facets', []);
        $body = $this->body('search?q=mug');
        $this->assertStringNotContainsString('silvershop-filters', $body);
        $this->assertStringContainsString('<div class="silvershop-listing" data-silvershop-listing>', $body);
    }

    public function testAColourShowsWithItsName(): void
    {
        $this->products(['Blue mug' => [10, 'Red'], 'Red mug' => [30, 'Bolt']]);

        $body = $this->body('search?maker=Red');
        $this->assertMatchesRegularExpression(
            '#<label class="silvershop-filter__label" for="silvershop-filter-maker-Red" title="Red">\s*'
            . '<svg class="silvershop-ui-swatch"[^>]*><circle[^>]* fill="\#c0392b"/></svg>\s*'
            . '<span class="silvershop-filter__name">Red</span>#',
            $body
        );
        $this->assertStringContainsString('silvershop-filter__options--swatches', $body);
        $this->assertMatchesRegularExpression(
            '#aria-label="Remove filter: Maker: Red">\s*<svg class="silvershop-ui-swatch"#',
            $body
        );
    }

    public function testALongFilterShowsMoreOnRequest(): void
    {
        Config::modify()->set(SearchPart::class, 'visible_options', 2);
        $this->products(['A' => [1, 'Acme'], 'B' => [1, 'Bolt'], 'C' => [1, 'Corp'], 'D' => [1, 'Dyne']]);

        $body = $this->body('search');
        preg_match('#id="silvershop-filter-maker".*?</fieldset>#s', $body, $group);
        $this->assertSame(2, substr_count(explode('<details', $group[0])[0], 'type="checkbox"'));
        $this->assertStringContainsString('<details class="silvershop-filter__more">', $group[0]);
        $this->assertStringContainsString('>Show 2 more</summary>', $group[0]);

        // A chosen value further down is in sight.
        $this->assertStringContainsString(
            '<details class="silvershop-filter__more" open>',
            $this->body('search?maker=Dyne')
        );

        // One more than fits shows as well: "Show 1 more" would save nothing.
        Config::modify()->set(SearchPart::class, 'visible_options', 3);
        $this->assertStringNotContainsString('silvershop-filter__more', $this->body('search'));
    }

    public function testWordsWithoutAResultOfferANextStep(): void
    {
        $this->category('Kitchen', $this->shop);
        $this->category('Garden', $this->shop);
        $this->category('Hidden', $this->shop, ['ShowInMenus' => false]);
        $this->products(['Blue mug' => [10]]);

        $body = $this->body('search?q=teapot');
        $this->assertStringContainsString('<strong>0</strong> results for “teapot”', $body);
        $this->assertStringContainsString('No products found for “teapot”', $body);
        $this->assertStringContainsString('Check the spelling, or try a shorter or more general word.', $body);
        $this->assertStringContainsString('href="/search">View all products</a>', $body);
        // One category at the top of the shop: the ones under it.
        preg_match_all('#<a class="silvershop-category-links__link" href="([^"]+)">([^<]+)<#', $body, $links);
        $this->assertSame(
            ['/shop/kitchen' => 'Kitchen', '/shop/garden' => 'Garden'],
            array_combine($links[1], $links[2])
        );
        $this->assertStringNotContainsString('silvershop-card-grid', $body);
    }

    public function testFiltersWithoutAResult(): void
    {
        $this->products(['Blue mug' => [10, 'Acme'], 'Red mug' => [30, 'Bolt']]);

        $body = $this->body('search?q=mug&maker=Acme&price=25-50');
        $this->assertStringContainsString('No products match these filters', $body);
        $this->assertStringContainsString(
            'href="/search?q=mug" data-silvershop-listing-link>Clear the filters</a>',
            $body
        );
        // The filters stay, so one can be taken off.
        $this->assertCount(2, $this->chips($body));
        $this->assertArrayHasKey('Maker', $this->filters($body));
        $this->assertStringNotContainsString('No products found for', $body);
    }

    public function testPageNumberThatIsTooHigh(): void
    {
        $this->products(['Blue mug' => [10], 'Red mug' => [12]]);

        $body = $this->body('search?q=mug&start=40&sort=newest');
        $this->assertStringContainsString('No products on this page', $body);
        $this->assertStringContainsString('href="/search?q=mug&amp;sort=newest">To the first page</a>', $body);
    }

    public function testStylesheetAndScriptCanBeTurnedOff(): void
    {
        Config::modify()->set(SearchPart::class, 'css', false);
        Config::modify()->set(SearchPart::class, 'js', false);
        $this->products(['Blue mug' => [10]]);

        $body = $this->body('search?q=mug');
        $this->assertStringNotContainsString('parts/search/client', $body);
        $this->assertStringNotContainsString('parts/category/client', $body);
        $this->assertStringContainsString('silvershop-filters__apply', $body);
        // Nothing that needs the script: the filters fold out on the page.
        $this->assertStringNotContainsString('data-silvershop-filters-scripted', $body);
        $this->assertStringNotContainsString('data-silvershop-filters-open', $body);
        $this->assertStringNotContainsString('<dialog', $body);
    }
}
