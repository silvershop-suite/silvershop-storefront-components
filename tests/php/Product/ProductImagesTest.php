<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Product\ProductImages;
use SilverShop\StorefrontComponents\Tests\Product\Stub\GalleryStub;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * The photos of a product: which, in what order, and which one belongs to a variation.
 */
class ProductImagesTest extends ProductTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate('ProductImagesTest');
        GalleryStub::$images = [];
    }

    protected function tearDown(): void
    {
        Product::remove_extension(GalleryStub::class);
        TestAssetStore::reset();
        parent::tearDown();
    }

    public function testOnePhotoHasNoSmallOnes(): void
    {
        $this->product(['ImageID' => $this->image('front')->ID]);

        $body = $this->body();
        $this->assertSame(1, substr_count($body, 'data-silvershop-product-enlarge'));
        $this->assertStringContainsString('alt="Mug"', $body);
        $this->assertStringContainsString('fetchpriority="high"', $body);
        $this->assertMatchesRegularExpression('/srcset="\S+ 300w, \S+ 300w"/', $body);
        $this->assertStringNotContainsString('data-silvershop-product-thumb', $body);
        $this->assertStringNotContainsString('placeholder', $body);
        $this->assertStringContainsString('<link itemprop="image" href="http', $body);
    }

    public function testVariationsBringTheirPhoto(): void
    {
        $red = $this->image('red');
        $product = $this->product(['ImageID' => $this->image('front')->ID], [
            'S Red' => ['Price' => 12, 'ImageID' => $red->ID],
            'M Red' => ['Price' => 12, 'ImageID' => $red->ID],
            'M Blue' => ['Price' => 12, 'ImageID' => $this->image('blue')->ID],
            'L Blue' => ['Price' => 12],
        ]);

        $images = ProductImages::of(Product::get()->byID($product->ID));
        // The red photo is of both sizes, the blue one of one.
        $this->assertSame(['Mug', 'Mug, Red', 'Mug, M, Blue'], $images->list()->column('Alt'));
        $numbers = [];
        foreach ($product->Variations() as $variation) {
            $numbers[$variation->InternalItemID] = $images->number($variation);
        }
        $this->assertEquals(['S Red' => 2, 'M Red' => 2, 'M Blue' => 3, 'L Blue' => 0], $numbers);

        $body = $this->body();
        $this->assertSame(3, substr_count($body, 'data-silvershop-product-thumb'));
        $this->assertSame(1, substr_count($body, 'aria-current="true" data-silvershop-product-thumb'));
        $this->assertStringContainsString('&quot;image&quot;:2', $body);
    }

    public function testDefaultImageIsOnlyThereWhenNothingElseIs(): void
    {
        $config = SiteConfig::current_site_config();
        $config->DefaultProductImageID = $this->image('default')->ID;
        $config->write();
        $product = $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);
        $this->assertSame(['Mug'], ProductImages::of(Product::get()->byID($product->ID))->list()->column('Alt'));

        $variation = $product->Variations()->first();
        $variation->ImageID = $this->image('own')->ID;
        $variation->write();
        $variation->publishSingle();
        $images = ProductImages::of(Product::get()->byID($product->ID))->list();
        $this->assertSame(['own.png'], array_map(static fn ($image) => $image->Image->Name, $images->toArray()));
    }

    public function testPhotosOfAGallery(): void
    {
        Product::add_extension(GalleryStub::class);
        $front = $this->image('front');
        GalleryStub::$images = [$this->image('side'), $front, $this->image('back')];
        $product = $this->product(['ImageID' => $front->ID]);

        $images = ProductImages::of(Product::get()->byID($product->ID))->list();
        $names = array_map(static fn ($image) => $image->Image->Name, $images->toArray());
        $this->assertSame(['front.png', 'side.png', 'back.png'], $names);
        $this->assertSame([1, 2, 3], $images->column('Number'));
    }

    public function testOwnPhotoOfAGalleryIsNotTheDefaultOne(): void
    {
        Product::add_extension(GalleryStub::class);
        GalleryStub::$images = [$this->image('own')];
        $product = $this->product([], ['S' => ['Price' => 12, 'ImageID' => $this->image('small')->ID]]);

        $images = ProductImages::of(Product::get()->byID($product->ID))->list();
        $this->assertSame(
            ['own.png', 'small.png'],
            array_map(static fn ($image) => $image->Image->Name, $images->toArray())
        );
    }

    public function testDamagedFileIsNotShown(): void
    {
        $image = Image::create();
        $image->setFromString('not an image', 'broken.png');
        $image->write();
        $image->publishSingle();
        $this->product(['ImageID' => $image->ID]);

        $this->assertStringContainsString('silvershop-product-images__placeholder', $this->body());
    }

    private function image(string $name): Image
    {
        $picture = imagecreatetruecolor(300, 200);
        // Each a colour of its own, or they would be one file.
        imagefill($picture, 0, 0, crc32($name) & 0xFFFFFF);
        ob_start();
        imagepng($picture);
        $image = Image::create();
        $image->setFromString((string) ob_get_clean(), $name . '.png');
        $image->write();
        $image->publishSingle();

        return $image;
    }
}
