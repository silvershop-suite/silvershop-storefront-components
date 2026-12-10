<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\ModuleDataStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\PageStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Model\ModelData;
use SilverStripe\View\SSViewer;

/**
 * Modules that are shown in their own look: the wishlist button and the reviews.
 */
class ProductModuleBlocksTest extends ProductTestCase
{
    private const MODULES = 'silvershop-suite/storefront-components:/tests/php/Product/modules-theme';

    protected static $required_extensions = [
        Product::class => [StockStub::class, ModuleDataStub::class],
        ProductController::class => [PageStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        ModuleDataStub::$data = [];
        PageStub::$hasWishlist = false;
        SSViewer::set_themes(['$public', self::MODULES, ProductPart::THEME, self::PAGE, '$default']);
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        (new \ReflectionProperty(ModelData::class, 'extra_methods'))->setValue(null, []);
    }

    public function testWishlistButton(): void
    {
        $this->product();
        $this->assertStringNotContainsString('wishlist', $this->body());

        PageStub::$hasWishlist = true;
        $body = $this->body();
        // The module's own address only works on a site with a base tag.
        $this->assertMatchesRegularExpression(
            '#</form>\s*<div[^>]+--below-button">\s*<div[^>]+-product-wishlist>.*action="/wishlist/toggle"#s',
            $body
        );
        // What the script says after it sent the form in the background.
        $this->assertMatchesRegularExpression(
            '#role="status"[^>]+-status data-saved="Added to wishlist" data-removed="Removed from wishlist"></p>#',
            $body
        );
        $this->assertStringContainsString('Save Mug', $body);

        Config::modify()->merge(ProductPart::class, 'blocks', ['wishlist' => false]);
        $this->assertStringNotContainsString('wishlist', $this->body());
    }

    public function testReviewsWithOneProductForSearchEngines(): void
    {
        ModuleDataStub::$data = ['RatingCount' => 12, 'AverageRating' => 4.6];
        $this->product();

        $body = $this->body();
        $this->assertStringContainsString('List of 12', $body);
        $this->assertStringContainsString('href="/mug#reviews"', $body);
        $this->assertStringNotContainsString('"@type":"Product"', $body);
        $this->assertSame(1, substr_count($body, 'https://schema.org/Product'));
        $this->assertMatchesRegularExpression(
            '#"ratingValue" content="4\.6">\s*<meta itemprop="reviewCount" content="12"#',
            $body
        );

        // Not for sale: still a product with a rating, without an offer.
        Product::get()->first()->update(['AllowPurchase' => false])->publishSingle();
        $body = $this->body();
        $this->assertStringContainsString('itemprop="aggregateRating"', $body);
        $this->assertStringNotContainsString('itemprop="offers"', $body);
    }

    public function testReviewsTurnedOff(): void
    {
        ModuleDataStub::$data = ['ReviewsEnabled' => false, 'RatingCount' => 12, 'AverageRating' => 4.6];
        $this->product();
        $this->assertStringNotContainsString('reviews', $this->body());
        $this->assertStringNotContainsString('aggregateRating', $this->body());

        ModuleDataStub::$data['QnaEnabled'] = true;
        $this->assertStringContainsString('Questions', $this->body());
    }

    public function testKnowsWhichModulesHaveTheirTemplate(): void
    {
        $page = ProductController::create($this->product());
        $this->assertTrue($page->SilverShopProductHasTemplate('SilverShop/Reviews/Includes/ProductReviews'));
        $this->assertFalse($page->SilverShopProductHasTemplate('SilverShop/NoSuchModule/Includes/Button'));
    }

    public function testReviewFormBringsTheBrowserBackToItself(): void
    {
        $this->product();
        $this->assertStringContainsString('action="/mug/ReviewForm#Form_ReviewForm"', $this->body());

        SSViewer::set_themes(['$public', self::MODULES, self::PAGE, '$default']);
        $product = Product::get()->first();
        $this->assertStringEndsWith('/ReviewForm', ProductController::create($product)->ReviewForm()->FormAction());
    }

    public function testASiteTakesOverABlock(): void
    {
        ModuleDataStub::$data = ['RatingCount' => 1, 'AverageRating' => 5.0];
        Config::modify()->merge(ProductPart::class, 'blocks', [
            'reviews' => ['template' => 'SilverShop/Wishlist/Includes/WishlistButton'],
        ]);
        $this->product();

        $body = $this->body();
        $this->assertStringNotContainsString('silvershop-product-reviews', $body);
        $this->assertStringContainsString('Save Mug', $body);
    }
}
