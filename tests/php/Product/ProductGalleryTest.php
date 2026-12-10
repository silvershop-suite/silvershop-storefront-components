<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Product\ProductImages;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\GalleryItemStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\GalleryMediaStub;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\ORM\DataObject;

/**
 * Photos and videos of a gallery, of the product and of its variations.
 */
class ProductGalleryTest extends ProductTestCase
{
    private const YOUTUBE = 'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ';

    private const VIMEO = 'https://player.vimeo.com/video/1084537?dnt=1';

    protected static $extra_dataobjects = [GalleryItemStub::class];

    protected static $required_extensions = [
        Product::class => [StockStub::class, GalleryMediaStub::class],
        Variation::class => [StockStub::class, GalleryMediaStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate('ProductGalleryTest');
        GalleryMediaStub::$asked = [];
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    public function testVideosWaitForAClick(): void
    {
        $product = $this->product(['ImageID' => $this->image('front')->ID]);
        $still = $this->image('still')->ID;
        $this->add($product, ['Title' => 'How it "works"', 'EmbedSrc' => self::YOUTUBE, 'ImageID' => $still]);
        // Without a picture.
        $this->add($product, ['Title' => 'Cleaning', 'EmbedSrc' => self::VIMEO]);

        $body = $this->body();
        // Nothing that the browser loads by itself.
        $this->assertDoesNotMatchRegularExpression('#<(iframe|script|link|img|source)[^>]+(youtube|vimeo)#i', $body);
        $this->assertMatchesRegularExpression(
            '#href="https://www\.youtube\.com/watch\?v=aqz-KE-bpKQ" target="_blank" rel="noopener"'
            . ' data-silvershop-product-video="' . preg_quote(self::YOUTUBE, '#') . '"#',
            $body
        );
        $this->assertStringContainsString('href="https://vimeo.com/1084537"', $body);
        $this->assertStringContainsString('alt="How it &quot;works&quot;"', $body);
        $this->assertStringContainsString('Video from YouTube', $body);
        $this->assertStringContainsString('Video from Vimeo', $body);
        $this->assertSame(1, substr_count($body, '<template data-silvershop-product-video-panel>'));
        preg_match_all('#aria-label="((?:Image|Video) \d)"#', $body, $labels);
        $this->assertSame(['Image 1', 'Video 2', 'Video 3'], $labels[1]);
        // The picture of a video isn't a photo of the product.
        $this->assertSame(1, substr_count($body, 'itemprop="image"'));
    }

    public function testVariationGoesToItsOwn(): void
    {
        $product = $this->product(['ImageID' => $this->image('front')->ID], [
            'S Red' => ['Price' => 12],
            'M Red' => ['Price' => 12, 'ImageID' => $this->image('red')->ID],
            'S Blue' => ['Price' => 12],
        ]);
        $variations = [];
        foreach ($product->Variations() as $variation) {
            $variations[$variation->InternalItemID] = $variation;
        }
        // A product with the same ID isn't this variation.
        $this->add($variations['S Red'], ['EmbedSrc' => self::YOUTUBE]);
        $this->add($variations['S Red'], ['Title' => 'Back', 'ImageID' => $this->image('back')->ID]);
        $other = $this->add($product, ['Title' => 'Other', 'ImageID' => $this->image('other')->ID]);
        $other->update(['ParentID' => $variations['S Blue']->ID])->write();

        DataObject::flush_and_destroy_cache();
        GalleryMediaStub::$asked = [];
        $images = ProductImages::of(Product::get()->byID($product->ID));
        $this->assertEquals(
            ['S Red' => 2, 'M Red' => 4, 'S Blue' => 0],
            array_map($images->number(...), $variations)
        );
        $this->assertSame(['Mug', 'Mug, S, Red', 'Back', 'Mug, M, Red'], $images->list()->column('Alt'));
        // Only who has a gallery is asked for it.
        $this->assertSame(['', 'S Red'], GalleryMediaStub::$asked);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function add(DataObject $parent, array $fields): GalleryItemStub
    {
        $item = GalleryItemStub::create($fields + ['ParentID' => $parent->ID, 'ParentClass' => $parent->ClassName]);
        $item->write();

        return $item;
    }

    private function image(string $name): Image
    {
        $picture = imagecreatetruecolor(30, 20);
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
