<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Search;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverShop\Search\Facet\FacetApplier;
use SilverShop\Search\Facet\FacetRegistry;
use SilverShop\Search\SearchPage;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverShop\StorefrontComponents\Search\SearchPart;
use SilverShop\StorefrontComponents\Tests\Search\Stub\MakerFacet;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * A shop with a search page and a category, and a filter of "another module" (the maker).
 */
abstract class SearchTestCase extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    protected ProductCategory $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        SSViewer::set_themes(['$public', SearchPart::THEME, CategoryPart::THEME, self::PAGE, '$default']);
        // Counted fresh for every request: a test makes other products in the same second as the one before.
        Config::modify()->set(FacetApplier::class, 'cache_facets', false);
        Config::modify()->merge(FacetRegistry::class, 'facets', ['maker' => MakerFacet::class]);

        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();
        $search = SearchPage::create(['Title' => 'Search', 'URLSegment' => 'search']);
        $search->write();
        $search->publishSingle();
        $this->shop = $this->category('Shop');
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    protected function body(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    /**
     * @return array<int, string>
     */
    protected function titles(string $body): array
    {
        preg_match_all('/<a class="silvershop-card__link"[^>]*>([^<]+)</', $body, $matches);

        return $matches[1];
    }

    /**
     * The groups of the filter form: legend => [value => [count, checked]].
     *
     * @return array<string, array<string, array{int, bool}>>
     */
    protected function filters(string $body): array
    {
        $filters = [];
        preg_match_all('#<fieldset class="silvershop-filter__group".*?</fieldset>#s', $body, $groups);
        foreach ($groups[0] as $group) {
            preg_match('#<legend class="silvershop-ui-hidden-text">([^<]*)</legend>#', $group, $legend);
            preg_match_all(
                '#<input class="silvershop-filter__input" type="checkbox" id="[^"]+" name="[^"]+" '
                . 'value="([^"]*)"( checked)?>.*?'
                . '<span class="silvershop-filter__count" aria-hidden="true">(\d+)</span>#s',
                $group,
                $options,
                PREG_SET_ORDER
            );
            foreach ($options as $option) {
                $filters[$legend[1]][html_entity_decode($option[1])] = [(int) $option[3], $option[2] !== ''];
            }
        }

        return $filters;
    }

    /**
     * The active filters: link => spoken name.
     *
     * @return array<string, string>
     */
    protected function chips(string $body): array
    {
        preg_match_all(
            '#<a class="silvershop-active-filters__chip" href="([^"]+)" rel="nofollow" data-silvershop-listing-link '
            . 'aria-label="([^"]+)"#',
            $body,
            $matches
        );

        return array_combine(
            array_map('html_entity_decode', $matches[1]),
            array_map('html_entity_decode', $matches[2])
        );
    }

    /**
     * @param array<string, mixed> $fields
     */
    protected function category(string $title, ?ProductCategory $parent = null, array $fields = []): ProductCategory
    {
        $category = ProductCategory::create();
        $category->update($fields + ['Title' => $title, 'ParentID' => (int) $parent?->ID]);
        $category->write();
        $category->publishSingle();

        return $category;
    }

    /**
     * @param array<string, array{0: float|int, 1?: string}> $products title => [price, maker]
     */
    protected function products(array $products, ?ProductCategory $category = null): void
    {
        foreach ($products as $title => $data) {
            $product = Product::create();
            $product->update([
                'Title' => $title,
                'BasePrice' => $data[0],
                'Model' => $data[1] ?? '',
                'ParentID' => ($category ?? $this->shop)->ID,
            ]);
            $product->write();
            $product->publishSingle();
        }
    }
}
