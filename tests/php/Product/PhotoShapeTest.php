<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\CardCache\ProductCardCacheExtension;
use SilverShop\Page\Product;
use SilverShop\Page\ProductCategory;
use SilverShop\StorefrontComponents\Category\CategoryPart;
use SilverShop\StorefrontComponents\Product\PhotoShape;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\Connect\Database;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;
use SilverStripe\View\SSViewer;

/**
 * The photo shape of a product: from the product, its nearest category, its other categories or the shop; its class on
 * the product page and the card; the card's photo cut to it; and no query per card in a list.
 */
class PhotoShapeTest extends ProductTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate('PhotoShapeTest');
        // Only what the shape adds for card-cache: with this part's card (its default since 1.2) the card adds its own.
        Config::modify()->set(ProductCardCacheExtension::class, 'card_template', 'Site/Card');
        // A page shown by another test remembers the methods of the product it had, module stubs included (one list
        // per class, kept until an extension of that class changes): forget them, as a new request does.
        \Closure::bind(static function (): void {
            static::$extra_methods = [];
        }, null, ModelData::class)();
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    public function testTheProductsOwnShapeComesFirst(): void
    {
        $shirts = $this->category('Shirts', 'portrait');
        $product = $this->product(['ParentID' => $shirts->ID, 'PhotoShape' => 'landscape']);

        $this->assertSame('landscape', $this->shapeOf($product));
    }

    public function testTheNearestCategoryWins(): void
    {
        $clothes = $this->category('Clothes', 'landscape');
        $shirts = $this->category('Shirts', 'portrait', $clothes);
        $polos = $this->category('Polos', '', $shirts);
        $hats = $this->category('Hats', '', $clothes);

        $this->assertSame('portrait', $this->shapeOf($this->product(['ParentID' => $polos->ID])));
        $hat = $this->product(['ParentID' => $hats->ID, 'URLSegment' => 'hat']);
        $this->assertSame('landscape', $this->shapeOf($hat));
        $this->assertSame('portrait', PhotoShape::ofCategory($polos));

        // Taken off the middle one: the top one counts for all.
        $shirts->PhotoShape = '';
        $shirts->write();
        $shirts->publishSingle();
        $this->assertSame('landscape', $this->shapeOf(Product::get()->filter('URLSegment', 'mug')->first()));
    }

    public function testOtherCategoriesCountWhenItsOwnHasNone(): void
    {
        $plain = $this->category('Plain');
        $sale = $this->category('Sale', 'landscape');
        $new = $this->category('New', 'portrait');
        $product = $this->product(['ParentID' => $plain->ID]);
        $product->ProductCategories()->add($new);
        $product->ProductCategories()->add($sale);

        // The first in the site tree: Sale was made first.
        $this->assertSame('landscape', $this->shapeOf($product));

        // Its own category with a shape goes first.
        $plain->PhotoShape = 'natural';
        $plain->write();
        $plain->publishSingle();
        $this->assertSame('natural', $this->shapeOf($product));
    }

    public function testTheShopsDefaultIsLast(): void
    {
        $product = $this->product(['ParentID' => $this->category('Plain')->ID]);
        // None at all: the stylesheet decides.
        $this->assertSame('', $this->shapeOf($product));

        Config::modify()->set(ProductPart::class, 'photo_shape', 'portrait');
        $this->assertSame('portrait', $this->shapeOf($product));
        $this->assertSame(['portrait', 'default'], PhotoShape::inherited($product));

        Config::modify()->set(ProductPart::class, 'photo_shape', 'oval');
        $this->assertSame('', $this->shapeOf($product));
    }

    public function testOnlyTheShopsShapesCount(): void
    {
        $product = $this->product(['ParentID' => $this->category('Shirts', 'portrait')->ID, 'PhotoShape' => 'oval']);
        $this->assertSame('portrait', $this->shapeOf($product));

        // A site adds one and leaves another out.
        Config::modify()->merge(ProductPart::class, 'photo_shapes', [
            'tall' => '2:3',
            'natural' => false,
            'Bad' => '1:1',
        ]);
        $this->assertSame(['square', 'portrait', 'landscape', 'tall'], array_keys(PhotoShape::options()));
        $this->assertSame('Tall (2:3)', PhotoShape::options()['tall']);
        $this->assertSame([2.0, 3.0], PhotoShape::ratio('tall'));
        $this->assertSame([1.0, 1.0], PhotoShape::ratio(''));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function shapes(): array
    {
        return [
            'square' => ['square'],
            'portrait' => ['portrait'],
            'landscape' => ['landscape'],
            'as uploaded' => ['natural'],
        ];
    }

    #[DataProvider('shapes')]
    public function testTheProductPageHasTheClassOfItsShape(string $shape): void
    {
        $this->product(['ParentID' => $this->category('Shirts', $shape)->ID]);

        $this->assertStringContainsString(
            'class="silvershop-product-images silvershop-product-images--' . $shape . '"',
            $this->body('shirts/mug')
        );
    }

    public function testWithoutAShapeTheFrameIsTheStylesheets(): void
    {
        $this->product();

        $this->assertStringContainsString('class="silvershop-product-images"', $this->body());
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function cardPhotos(): array
    {
        // The photo is 300 x 200, and never made larger.
        return [
            'none' => ['', 200, 200],
            'square' => ['square', 200, 200],
            'portrait' => ['portrait', 160, 200],
            'landscape' => ['landscape', 267, 200],
            'as uploaded' => ['natural', 300, 200],
        ];
    }

    #[DataProvider('cardPhotos')]
    public function testTheCardHasTheClassAndAPhotoCutToItsShape(string $shape, int $width, int $height): void
    {
        $product = $this->product([
            'ParentID' => $this->category('Shirts', $shape)->ID,
            'ImageID' => $this->image('front')->ID,
        ]);

        $html = (string) $this->fresh($product)->renderWith('SilverShop/Storefront/Card/ProductCard');
        $class = $shape === '' ? '' : ' silvershop-card--' . $shape;
        $this->assertStringContainsString('<li class="silvershop-card' . $class . '">', $html);
        $this->assertStringContainsString(sprintf('width="%d" height="%d"', $width, $height), $html);
        $this->assertStringNotContainsString(' style=', $html);
    }

    public function testAListOfCardsAsksNothingPerCard(): void
    {
        $clothes = $this->category('Clothes', 'landscape');
        $shirts = $this->category('Shirts', 'portrait', $clothes);
        $plain = $this->category('Plain');
        $sale = $this->category('Sale', 'natural');
        for ($number = 1; $number <= 12; $number++) {
            $parent = [$shirts, $clothes, $plain][$number % 3];
            $product = $this->product([
                'Title' => 'Product ' . $number,
                'URLSegment' => 'product-' . $number,
                'ParentID' => $parent->ID,
                'PhotoShape' => $number === 5 ? 'square' : '',
            ]);
            if ($parent === $plain) {
                $product->ProductCategories()->add($sale);
            }
        }

        // As a new request: nothing known yet.
        PhotoShape::reset();
        DataObject::flush_and_destroy_cache();
        $products = Product::get()->filter('URLSegment:StartsWith', 'product-')->sort('ID')->toArray();
        $shapes = [];
        $queries = $this->queries(function () use ($products, &$shapes): void {
            foreach ($products as $product) {
                $shapes[] = PhotoShape::of($product);
                $parts = [];
                $product->extend('updateProductCardFingerprint', $parts);
            }
        });

        // The categories, and which products are in other ones: once for the whole list.
        $this->assertSame(2, $queries);
        $this->assertSame(
            ['landscape', 'natural', 'portrait', 'landscape', 'square', 'portrait', 'landscape', 'natural', 'portrait',
                'landscape', 'natural', 'portrait'],
            $shapes
        );
        // Another product with a shape of its own asks nothing.
        $this->assertSame(0, $this->queries(fn () => PhotoShape::of($products[4])));
    }

    public function testCardCacheSeesTheShapeOfTheCategory(): void
    {
        $shirts = $this->category('Shirts', 'portrait');
        $product = $this->product(['ParentID' => $shirts->ID]);
        $parts = [];
        $this->fresh($product)->extend('updateProductCardFingerprint', $parts);
        $this->assertSame(['shape:portrait'], $parts);

        $shirts->PhotoShape = 'landscape';
        $shirts->write();
        $shirts->publishSingle();
        $parts = [];
        $this->fresh($product)->extend('updateProductCardFingerprint', $parts);
        $this->assertSame(['shape:landscape'], $parts);
    }

    public function testTheSettingIsInTheCmsOnce(): void
    {
        $shirts = $this->category('Shirts', 'portrait');
        $product = $this->product(['ParentID' => $shirts->ID]);

        $fields = $product->getCMSFields();
        // Once: a product puts the fields of extensions in its form itself.
        $this->assertArrayHasKey('PhotoShape', $fields->dataFields());
        $field = $fields->dataFieldByName('PhotoShape');
        $this->assertInstanceOf(DropdownField::class, $field);
        // Right after the photo, wherever that is.
        $names = array_map(
            static fn ($field): string => (string) $field->getName(),
            $field->getContainerFieldList()->toArray()
        );
        $this->assertSame('Image', $names[array_search('PhotoShape', $names, true) - 1]);
        $this->assertSame('Like its category: Portrait (4:5)', $field->getEmptyString());
        $this->assertSame(['square', 'portrait', 'landscape', 'natural'], array_keys($field->getSource()));

        $field = $shirts->getCMSFields()->dataFieldByName('PhotoShape');
        $this->assertInstanceOf(DropdownField::class, $field);
        $this->assertSame('Shop default', $field->getEmptyString());

        // Without a part that shows it, it does nothing.
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        Config::modify()->set(ProductPart::class, 'enabled', false);
        Config::modify()->set(CategoryPart::class, 'enabled', false);
        $this->assertNull($product->getCMSFields()->dataFieldByName('PhotoShape'));
    }

    private function category(string $title, string $shape = '', ?ProductCategory $parent = null): ProductCategory
    {
        $category = ProductCategory::create([
            'Title' => $title,
            'URLSegment' => strtolower($title),
            'ParentID' => $parent?->ID ?? 0,
            'PhotoShape' => $shape,
        ]);
        $category->write();
        $category->publishSingle();

        return $category;
    }

    /**
     * As a page in a new request gets it.
     */
    private function shapeOf(Product $product): string
    {
        PhotoShape::reset();

        return PhotoShape::of($this->fresh($product));
    }

    private function fresh(Product $product): Product
    {
        DataObject::flush_and_destroy_cache();
        PhotoShape::reset();

        return Product::get()->byID($product->ID);
    }

    /**
     * How many queries the database gets, counted the way ?showqueries does.
     */
    private function queries(callable $callback): int
    {
        $database = DB::get_conn();
        $count = \Closure::bind(function (): int {
            return (int) $this->queryCount;
        }, $database, Database::class);
        $kernel = Injector::inst()->get(Kernel::class);
        $environment = $kernel->getEnvironment();
        $kernel->setEnvironment(Kernel::DEV);
        $_REQUEST['showqueries'] = 'whitelist';
        try {
            $before = $count();
            DB::query('SELECT 1');
            $this->assertSame($before + 1, $count(), 'queries are counted');
            $before = $count();
            $callback();

            return $count() - $before;
        } finally {
            unset($_REQUEST['showqueries']);
            $kernel->setEnvironment($environment);
        }
    }

    private function image(string $name): Image
    {
        $picture = imagecreatetruecolor(300, 200);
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
