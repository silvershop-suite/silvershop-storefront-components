<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Category;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The category page: products, sort list, page numbers, subcategories and what an empty category shows.
 */
class CategoryPartTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    private const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    private ProductCategory $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        SSViewer::set_themes(['$public', CategoryPart::THEME, self::PAGE, '$default']);
        Config::modify()->set(ProductCategory::class, 'page_length', 2);

        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();
        $this->shop = $this->category('Shop');
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testFollowsTheThemes(): void
    {
        $this->assertTrue(CategoryPart::isEnabled());
        SSViewer::set_themes(['$public', '$default']);
        $this->assertFalse(CategoryPart::isEnabled());
        Config::modify()->set(CategoryPart::class, 'enabled', true);
        $this->assertTrue(CategoryPart::isEnabled());
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $this->products(['Mug' => 10]);

        $body = $this->body('shop');
        $this->assertStringContainsString('silvershop-product-category__list', $body);
        $this->assertStringContainsString('sort=alphabetical', $body);
        $this->assertStringNotContainsString('parts/card', $body);
        $this->assertStringNotContainsString('parts/category', $body);
        $this->assertStringNotContainsString('silvershop-category', $body);
    }

    public function testShowsTheProductsWithTheirNumber(): void
    {
        $this->shop->Content = '<p>All our things</p>';
        $this->shop->write();
        $this->shop->publishSingle();
        $this->products(['Plate' => 5, 'Mug' => 10, 'Bowl' => 8]);

        $body = $this->body('shop');
        $this->assertStringContainsString('<h1 class="silvershop-category__title">Shop</h1>', $body);
        $this->assertStringContainsString('<p>All our things</p>', $body);
        $this->assertStringContainsString('3 products', $body);
        $this->assertSame(['Bowl', 'Mug'], $this->titles($body));
        foreach (['base/client/base.css', 'card/client/card.css', 'category/client/category.css'] as $file) {
            $this->assertStringContainsString('parts/' . $file, $body);
        }
        $this->assertStringContainsString('parts/category/client/category.js', $body);
        $this->assertStringNotContainsString('productcategory.css', $body);
    }

    public function testTakesTheWidthOfTheSite(): void
    {
        $this->assertStringContainsString('silvershop-ui silvershop-category container">', $this->body('shop'));
        Config::modify()->set(ComponentsTemplateGlobals::class, 'container_class', 'container-xl');
        $this->assertStringContainsString('silvershop-category container-xl">', $this->body('shop'));
    }

    public function testStylesheetAndScriptCanBeTurnedOff(): void
    {
        Config::modify()->set(CategoryPart::class, 'css', false);
        Config::modify()->set(CategoryPart::class, 'js', false);
        $this->products(['Plate' => 5, 'Mug' => 10]);

        $body = $this->body('shop');
        $this->assertStringNotContainsString('parts/category/client', $body);
        // Nothing sends the sort list by itself, so its button stays.
        $this->assertStringNotContainsString('data-silvershop-category-sort', $body);
        $this->assertStringContainsString('silvershop-category-toolbar__apply', $body);
    }

    public function testAddsToTheCartWithAndWithoutTheCartPart(): void
    {
        $this->products(['Mug' => 10]);
        preg_match('/<form class="silvershop-card__form" method="post" action="([^"]+)"/', $this->body('shop'), $form);

        $response = $this->post($form[1], [], ['Referer' => '/shop']);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(1, (int) ShoppingCart::curr()->Items()->first()->Quantity);

        Config::modify()->set(CartPart::class, 'enabled', true);
        $answer = $this->post($form[1], [], ['Accept' => 'application/json', 'X-Silvershop-Cart' => 'side']);
        $data = json_decode((string) $answer->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($data['success']);
        $this->assertSame(2, $data['count']);
        $this->assertStringContainsString('Mug', $data['fragments']['side']);
    }

    /**
     * @param array<int, string> $titles
     */
    #[DataProvider('orders')]
    public function testSorts(string $sort, array $titles, string $selected): void
    {
        $this->products(['Plate' => 5, 'Mug' => 10, 'Bowl' => 8]);
        Config::modify()->set(ProductCategory::class, 'page_length', 12);

        $body = $this->body('shop?sort=' . $sort);
        $this->assertSame($titles, $this->titles($body));
        $this->assertSame(1, preg_match_all('/<option value="[^"]*" selected>([^<]+)</', $body, $matches));
        $this->assertSame($selected, $matches[1][0]);
    }

    /**
     * @return array<string, array{string, array<int, string>, string}>
     */
    public static function orders(): array
    {
        return [
            'the shop\'s own' => ['', ['Bowl', 'Mug', 'Plate'], 'Name (A-Z)'],
            'cheapest first' => ['price-asc', ['Plate', 'Bowl', 'Mug'], 'Price: low to high'],
            'most expensive first' => ['price-desc', ['Mug', 'Bowl', 'Plate'], 'Price: high to low'],
            'newest first' => ['newest', ['Bowl', 'Mug', 'Plate'], 'Newest'],
            'a name of before' => ['prijs', ['Bowl', 'Mug', 'Plate'], 'Name (A-Z)'],
        ];
    }

    public function testSortListFollowsTheShop(): void
    {
        $this->products(['Plate' => 5, 'Mug' => 10]);
        Config::modify()->set(Product::class, 'default_sort', '"Sort" ASC');
        $options = ['newest' => false, 'heavy' => ['Weight' => 'DESC']];
        Config::modify()->merge(CategoryPart::class, 'sort_options', $options);

        preg_match_all('/<option value="([^"]*)"[^>]*>([^<]+)</', $this->body('shop'), $matches);
        $this->assertSame(
            ['' => 'Recommended', 'name' => 'Name (A-Z)', 'price-asc' => 'Price: low to high',
                'price-desc' => 'Price: high to low', 'heavy' => 'heavy'],
            array_combine($matches[1], $matches[2])
        );
    }

    public function testAnotherOrderStartsAtPageOneAndKeepsTheRest(): void
    {
        $this->products(['Plate' => 5, 'Mug' => 10, 'Bowl' => 8]);

        $body = $this->body('shop?start=2&sort=newest&colour=red&label[]=a%26b');
        preg_match('/<form class="silvershop-category-toolbar__sort".*?<label/s', $body, $form);
        $this->assertStringContainsString('action="/shop"', $form[0]);
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $form[0], $fields);
        $this->assertSame(['colour' => 'red', 'label[0]' => 'a&amp;b'], array_combine($fields[1], $fields[2]));
    }

    public function testPageLinks(): void
    {
        $this->products(array_combine(range('A', 'E'), range(1, 5)));

        $body = $this->body('shop?start=2&sort=price-asc&colour=red');
        $this->assertSame(['C', 'D'], $this->titles($body));
        $this->assertSame(
            [
                '1' => '/shop?colour=red&amp;sort=price-asc',
                '2' => '/shop?colour=red&amp;sort=price-asc&amp;start=2',
                '3' => '/shop?colour=red&amp;sort=price-asc&amp;start=4',
            ],
            $this->pages($body)
        );
        $this->assertSame(1, preg_match_all('/aria-label="Page 2" aria-current="page"/', $body));
        $this->assertSame(1, substr_count($body, 'rel="prev"'));
        $this->assertSame(1, substr_count($body, 'rel="next"'));
        $this->assertStringNotContainsString('rel="prev"', $this->body('shop'));
        $this->assertStringNotContainsString('rel="next"', $this->body('shop?start=4'));
    }

    public function testPageTwoAndLaterSayWhichPageInTheTitle(): void
    {
        $this->products(array_combine(range('A', 'E'), range(1, 5)));

        $first = $this->body('shop');
        $this->assertStringContainsString('<title>Shop</title>', $first);
        $this->assertMatchesRegularExpression('#<h1 class="silvershop-category__title">Shop</h1>#', $first);

        $second = $this->body('shop?start=2');
        $this->assertStringContainsString('<title>Shop – page 2</title>', $second);
        $this->assertMatchesRegularExpression('#<h1 class="silvershop-category__title">Shop</h1>#', $second, 'heading');
    }

    /**
     * @param array<int, int|string> $expected
     */
    #[DataProvider('manyPages')]
    public function testManyPages(int $current, array $expected): void
    {
        $this->products(array_combine(range('A', 'I'), range(1, 9)));
        Config::modify()->set(ProductCategory::class, 'page_length', 1);

        $body = $this->body('shop?start=' . ($current - 1));
        preg_match_all('/silvershop-category-pages__(?:link|gap)"[^>]*>([^<]+)</', $body, $matches);
        $this->assertSame($expected, $matches[1]);
    }

    /**
     * @return array<string, array{int, array<int, string>}>
     */
    public static function manyPages(): array
    {
        return [
            'first' => [1, ['1', '2', '&hellip;', '9']],
            'a gap of one page is that page' => [4, ['1', '2', '3', '4', '5', '&hellip;', '9']],
            'middle' => [5, ['1', '&hellip;', '4', '5', '6', '&hellip;', '9']],
            'last' => [9, ['1', '&hellip;', '8', '9']],
        ];
    }

    public function testOnePageHasNoPageNumbersAndOneProductNoSortList(): void
    {
        $this->products(['Mug' => 10]);

        $body = $this->body('shop');
        $this->assertStringContainsString('<strong>1</strong> product<', $body);
        $this->assertStringNotContainsString('silvershop-category-pages', $body);
        $this->assertStringNotContainsString('<select', $body);
    }

    public function testPageNumberThatIsTooHigh(): void
    {
        $this->products(['Plate' => 5, 'Mug' => 10, 'Bowl' => 8]);

        $body = $this->body('shop?start=40&sort=newest');
        $this->assertStringContainsString('No products on this page', $body);
        $this->assertStringContainsString('href="/shop?sort=newest"', $body);
        $this->assertStringNotContainsString('silvershop-card-grid', $body);
    }

    public function testEmptyCategoryLeadsToItsParent(): void
    {
        $this->category('Cups', $this->shop);

        $body = $this->body('shop/cups');
        $this->assertStringContainsString('No products here yet', $body);
        $this->assertMatchesRegularExpression('#href="/shop">Back to Shop</a>#', $body);

        $this->category('Alone');
        $body = $this->body('alone');
        $this->assertStringContainsString('No products here yet', $body);
        $this->assertStringNotContainsString('Back to', $body);
    }

    public function testSubcategories(): void
    {
        $this->category('Cups', $this->shop);
        $this->category('Hidden', $this->shop, ['ShowInMenus' => false]);
        $this->category('Staff only', $this->shop, ['CanViewType' => 'LoggedInUsers']);

        $body = $this->body('shop');
        preg_match_all('/<a class="silvershop-category-links__link" href="([^"]+)">([^<]+)</', $body, $matches);
        $this->assertSame(['/shop/cups' => 'Cups'], array_combine($matches[1], $matches[2]));
        // Nothing to say about products: the subcategories are what there is.
        $this->assertStringNotContainsString('silvershop-category-empty', $body);
        $this->assertStringNotContainsString('silvershop-category-links', $this->body('shop/cups'));
    }

    private function body(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    /**
     * @return array<int, string>
     */
    private function titles(string $body): array
    {
        preg_match_all('/<a class="silvershop-card__link"[^>]*>([^<]+)</', $body, $matches);

        return $matches[1];
    }

    /**
     * @return array<int|string, string> number => link
     */
    private function pages(string $body): array
    {
        preg_match_all('/<a class="silvershop-category-pages__link" href="([^"]+)"[^>]*>(\d+)</', $body, $matches);

        return array_combine($matches[2], $matches[1]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function category(string $title, ?ProductCategory $parent = null, array $fields = []): ProductCategory
    {
        $category = ProductCategory::create();
        $category->update($fields + ['Title' => $title, 'ParentID' => (int) $parent?->ID]);
        $category->write();
        $category->publishSingle();

        return $category;
    }

    /**
     * @param array<string, float|int> $products title => price, in the order they were made
     */
    private function products(array $products): void
    {
        foreach ($products as $title => $price) {
            $product = Product::create();
            $product->update(['Title' => $title, 'BasePrice' => $price, 'ParentID' => $this->shop->ID]);
            $product->write();
            $product->publishSingle();
        }
    }
}
