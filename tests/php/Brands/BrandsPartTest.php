<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Brands;

use SilverShop\Brands\Brand;
use SilverShop\Brands\BrandsPage;
use SilverShop\Cart\ShoppingCart;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Brands\BrandsPart;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * The page with all brands, in groups by their first letter, and a brand's page with its products as cards.
 */
class BrandsPartTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    private const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        SSViewer::set_themes(['$public', BrandsPart::THEME, self::PAGE, '$default']);
        foreach ([CartPage::class => 'cart', BrandsPage::class => 'brands'] as $class => $segment) {
            $page = $class::create(['Title' => ucfirst($segment), 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        TestAssetStore::reset();
        parent::tearDown();
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $this->brand('Acme');

        foreach (['brands', 'brands/acme'] as $url) {
            $body = $this->body($url);
            $this->assertStringContainsString('Acme', $body);
            $this->assertStringNotContainsString('silvershop-brand', $body);
            $this->assertStringNotContainsString('parts/brands/client', $body);
        }
    }

    public function testEveryBrandStandsUnderItsLetter(): void
    {
        foreach (['Zeta', 'bolt', 'Éclair', '3M', 'Apple & Co', 'Acme'] as $title) {
            $this->brand($title);
        }

        $body = $this->body('brands');
        $this->assertStringContainsString('parts/brands/client/brands.css', $body);
        $this->assertStringContainsString('<h1 class="silvershop-brands__title">Brands</h1>', $body);
        $this->assertStringContainsString('6 to explore', $body);
        $groups = [];
        foreach (array_slice(explode('<h2 class="silvershop-brands__letter">', $body), 1) as $group) {
            preg_match_all('#<span class="silvershop-brand-card__name">([^<]+)</span>#', $group, $names);
            $groups[strstr($group, '<', true)] = $names[1];
        }
        $this->assertSame(
            ['A' => ['Acme', 'Apple &amp; Co'], 'B' => ['bolt'], 'E' => ['Éclair'], 'Z' => ['Zeta'], '#' => ['3M']],
            $groups
        );

        // The bar has every letter, and a link for those with brands.
        preg_match_all('~<a class="silvershop-brands__letter-link" href="[^"#]*#([^"]+)">(.)</a>~', $body, $links);
        $this->assertSame(['A', 'B', 'E', 'Z', '#'], $links[2]);
        foreach ($links[1] as $anchor) {
            $this->assertStringContainsString('id="' . $anchor . '"', $body);
        }
        $this->assertSame(22, substr_count($body, 'silvershop-brands__letter-link--empty'));
    }

    public function testACardHasTheLogoOrTheFirstLetterAndTheNumberOfProducts(): void
    {
        $acme = $this->brand('Acme', ['LogoID' => $this->image()->ID]);
        $bolt = $this->brand('bolt');
        $this->product('Mug', $acme);
        $this->product('Plate', $acme);
        $this->product('Bowl', $bolt);
        $this->brand('Corp');

        $cards = explode('<a class="silvershop-brand-card"', $this->body('brands'));
        $this->assertCount(4, $cards);
        $this->assertStringContainsString('href="/brands/acme"', $cards[1]);
        $this->assertStringContainsString('<img src="', $cards[1]);
        $this->assertStringContainsString('silvershop-brand-card__count">2 products</span>', $cards[1]);
        $this->assertStringContainsString('silvershop-brand-card__initial" aria-hidden="true">B</span>', $cards[2]);
        $this->assertStringContainsString('silvershop-brand-card__count">1 product</span>', $cards[2]);
        $this->assertStringNotContainsString('silvershop-brand-card__count', $cards[3], 'no products');
    }

    public function testTheFeaturedBrandsStandOnTop(): void
    {
        $this->brand('Acme');
        $this->assertStringNotContainsString('silvershop-brands__featured', $this->body('brands'));

        $this->brand('Bolt', ['Featured' => true, 'Description' => 'Nuts and bolts.']);
        $body = $this->body('brands');
        $this->assertSame(1, substr_count($body, '<a class="silvershop-brand-feature"'));
        $this->assertStringContainsString('<h3 class="silvershop-brand-feature__name">Bolt</h3>', $body);
        $this->assertStringContainsString('silvershop-brand-feature__summary">Nuts and bolts.</p>', $body);
    }

    public function testWithoutBrands(): void
    {
        $body = $this->body('brands');
        $this->assertStringContainsString('No brands to show yet.', $body);
        $this->assertStringNotContainsString('silvershop-brands__letters', $body);
    }

    public function testABrandsPageHasItsProductsAsCards(): void
    {
        Config::modify()->set(BrandsPage::class, 'products_per_page', 2);
        $acme = $this->brand('Acme', [
            'Content' => '<p>Since 1949.</p>',
            'Website' => 'https://acme.test',
            'BannerID' => $this->image()->ID,
        ]);
        foreach (['Bowl', 'Mug', 'Plate'] as $title) {
            $this->product($title, $acme);
        }
        $this->product('Spoon', $this->brand('Bolt'));

        $body = $this->body('brands/acme');
        $this->assertStringContainsString('<h1 class="silvershop-brand__title">Acme</h1>', $body);
        $this->assertSame(1, substr_count($body, '<h1'));
        $this->assertStringContainsString('<img class="silvershop-brand__banner"', $body);
        $this->assertStringContainsString('<p>Since 1949.</p>', $body);
        $this->assertStringContainsString('<a href="https://acme.test" rel="nofollow noopener"', $body);
        $this->assertStringContainsString('toolbar__count"><strong>3</strong> products</p>', $body);
        $this->assertStringNotContainsString('<select', $body, 'no sort list');
        $this->assertCount(2, $this->titles($body));
        $this->assertStringContainsString('href="/brands/acme?start=2"', $body);
        foreach (['base/client/base.css', 'card/client/card.css', 'category/client/category.css'] as $file) {
            $this->assertStringContainsString('parts/' . $file, $body);
        }

        $this->assertCount(1, $this->titles($this->body('brands/acme?start=2')));
        $body = $this->body('brands/acme?start=40');
        $this->assertStringContainsString('No products on this page', $body);
        $this->assertStringContainsString('href="/brands/acme">To the first page</a>', $body);
        $this->assertSame(404, $this->get('brands/nobody')->getStatusCode());
    }

    public function testABrandWithoutProducts(): void
    {
        $this->brand('Acme');

        $body = $this->body('brands/acme');
        $this->assertStringContainsString('No products in this brand yet.', $body);
        $this->assertStringNotContainsString('silvershop-category-toolbar', $body);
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
     * @param array<string, mixed> $fields
     */
    private function brand(string $title, array $fields = []): Brand
    {
        $brand = Brand::create(['Title' => $title] + $fields);
        $brand->write();

        return $brand;
    }

    private function product(string $title, Brand $brand): void
    {
        $product = Product::create(['Title' => $title, 'BasePrice' => 10, 'BrandID' => $brand->ID]);
        $product->write();
        $product->publishSingle();
    }

    private function image(): Image
    {
        TestAssetStore::activate('BrandsPartTest');
        $canvas = imagecreatetruecolor(40, 40);
        ob_start();
        imagepng($canvas);
        $image = Image::create();
        $image->setFromString((string) ob_get_clean(), 'logo.png');
        $image->write();
        $image->publishSingle();

        return $image;
    }
}
