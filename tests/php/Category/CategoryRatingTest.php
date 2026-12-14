<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Category;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\CardBrandStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\CardModulesStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\CardReviewStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\i18n\i18n;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * "Best rated" in the sort list: only with the average that silvershop-suite/reviews keeps on the product, and the
 * cards of the page with what the modules add.
 */
class CategoryRatingTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected static $extra_dataobjects = [
        CardBrandStub::class,
        CardReviewStub::class,
    ];

    protected static $required_extensions = [
        Product::class => [CardModulesStub::class],
    ];

    private const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    private ProductCategory $shop;

    protected function setUp(): void
    {
        parent::setUp();
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        CardModulesStub::$reviewsEnabled = true;
        SSViewer::set_themes(['$public', CategoryPart::THEME, self::PAGE, '$default']);
        Config::modify()->set(ProductCategory::class, 'page_length', 12);
        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();
        $this->shop = ProductCategory::create(['Title' => 'Shop']);
        $this->shop->write();
        $this->shop->publishSingle();
        // Made in this order, with these averages.
        foreach (['Plate' => 3.5, 'Mug' => 0, 'Bowl' => 4.8, 'Cup' => 4.8] as $title => $average) {
            $product = Product::create([
                'Title' => $title,
                'BasePrice' => 5,
                'ParentID' => $this->shop->ID,
                'AverageRating' => $average,
            ]);
            $product->write();
            $product->publishSingle();
        }
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        CardModulesStub::$reviewsEnabled = true;
        parent::tearDown();
    }

    public function testBestRatedFirst(): void
    {
        $body = $this->body('shop?sort=rating');
        $this->assertSame(['Bowl', 'Cup', 'Plate', 'Mug'], $this->titles($body));
        $this->assertMatchesRegularExpression('#<option value="rating" selected>Best rated</option>#', $body);

        i18n::set_locale('nl_NL');
        $this->assertStringContainsString('>Best beoordeeld</option>', $this->body('shop'));
    }

    public function testNotWhenReviewsAreOff(): void
    {
        CardModulesStub::$reviewsEnabled = false;
        $body = $this->body('shop?sort=rating');

        $this->assertStringNotContainsString('value="rating"', $body);
        $this->assertSame(['Bowl', 'Cup', 'Mug', 'Plate'], $this->titles($body), 'the shop\'s own order');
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
}
