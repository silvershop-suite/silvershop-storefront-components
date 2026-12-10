<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Discounts\Page\GiftVoucherProduct;
use SilverShop\Forms\VariationForm;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\ProductModulesStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\View\Requirements;

/**
 * Each kind of product gets the right button, price and badge on its card.
 */
class ProductCardTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $required_extensions = [
        Product::class => [StockStub::class, ProductModulesStub::class],
        Variation::class => [StockStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        StockStub::$stock = [];
        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();
    }

    public function testSimpleProductIsAddedFromTheCard(): void
    {
        $product = $this->product(['Title' => 'Mug "XL" <b>']);
        $this->assertSame('add', $product->SilverShopCard()->Action);

        $html = $this->render($product);
        $this->assertMatchesRegularExpression(
            '#<form[^>]+method="post" action="[^"]*cart/add/[^"]+/' . $product->ID . '#',
            $html
        );
        $this->assertStringContainsString('data-silvershop-cart-add="Mug &quot;XL&quot; &lt;b&gt;"', $html);
        $this->assertStringContainsString('Add to cart<span class="silvershop-ui-hidden-text">: Mug &quot;XL', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('10.00', $html);
        $this->assertStringNotContainsString('From', $html);
    }

    public function testProductWithVariationsIsChosenOnItsOwnPage(): void
    {
        $product = $this->product([], [12, 15]);
        $this->assertSame('choose', $product->SilverShopCard()->Action);

        $html = $this->render($product);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertMatchesRegularExpression('#<a class="silvershop-ui-button[^>]+href="[^"]*mug"#', $html);
        $this->assertStringContainsString('Choose options', $html);
    }

    /**
     * @param array<int, float> $variations
     */
    #[DataProvider('prices')]
    public function testPrice(float $basePrice, array $variations, float $price, bool $isFrom): void
    {
        $card = $this->product(['BasePrice' => $basePrice], $variations)->SilverShopCard();

        $this->assertTrue($card->HasPrice);
        $this->assertSame($price, (float) $card->Price->getValue());
        $this->assertSame($isFrom, $card->IsFrom);
    }

    /**
     * @return array<string, array{float, array<int, float>, float, bool}>
     */
    public static function prices(): array
    {
        return [
            'no variations' => [10, [], 10, false],
            'one price' => [10, [12, 12], 12, false],
            'several prices' => [0, [15, 12, 18], 12, true],
            'variations without a price of their own' => [10, [0, 0], 10, false],
        ];
    }

    public function testFromPriceIsShown(): void
    {
        $this->assertMatchesRegularExpression(
            '#__from">From</span>\s*<span class="silvershop-ui-price__value">[^<]*12\.00#',
            $this->render($this->product([], [12, 15]))
        );
    }

    public function testWhatNeedsAChoice(): void
    {
        $this->assertSame('choose', $this->product(['InternalItemID' => 'own-form'])->SilverShopCard()->Action);
        $this->assertSame('choose', $this->product(['InternalItemID' => 'by-measure'])->SilverShopCard()->Action);

        $voucher = GiftVoucherProduct::create(['Title' => 'Voucher', 'URLSegment' => 'voucher', 'BasePrice' => 25]);
        $voucher->write();
        $voucher->publishSingle();
        $this->assertSame('choose', $voucher->SilverShopCard()->Action);
    }

    public function testASiteSaysWhichFormsAndProductsNeedAChoice(): void
    {
        Config::modify()->merge(CardPart::class, 'plain_forms', [VariationForm::class]);
        $this->assertSame('add', $this->product(['InternalItemID' => 'own-form'])->SilverShopCard()->Action);

        Config::modify()->merge(CardPart::class, 'choice_products', [Product::class]);
        $this->assertSame('choose', $this->product()->SilverShopCard()->Action);
    }

    public function testSoldOut(): void
    {
        StockStub::$stock = ['mug' => 0];
        $product = $this->product(['InternalItemID' => 'mug']);

        $this->assertSame('', $product->SilverShopCard()->Action);
        $this->assertSame('sold-out', $product->SilverShopCard()->Badge->Type);

        $html = $this->render($product);
        $this->assertStringContainsString('Sold out', $html);
        $this->assertStringContainsString('silvershop-card--sold-out', $html);
        $this->assertStringNotContainsString('silvershop-ui-button', $html);
        $this->assertStringContainsString('10.00', $html);
    }

    public function testVariationsAreSoldOutWhenAllAre(): void
    {
        StockStub::$stock = ['v0' => 0, 'v1' => 2];
        $card = $this->product([], [12, 15])->SilverShopCard();
        $this->assertSame('choose', $card->Action);
        $this->assertNull($card->Badge);

        StockStub::$stock = ['v0' => 0, 'v1' => 0];
        $card = $this->product([], [12, 15])->SilverShopCard();
        $this->assertSame('', $card->Action);
        $this->assertSame('sold-out', $card->Badge->Type);
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('notForSale')]
    public function testNotForSaleIsNotSoldOut(array $fields, bool $hasPrice): void
    {
        StockStub::$stock = ['empty' => 0];
        $product = $this->product($fields);
        $card = $product->SilverShopCard();

        $this->assertSame('', $card->Action);
        $this->assertNull($card->Badge);
        $this->assertSame($hasPrice, $card->HasPrice);
        $this->assertSame($hasPrice, str_contains($this->render($product), 'silvershop-ui-price'));
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function notForSale(): array
    {
        return [
            'not for sale online' => [['AllowPurchase' => false], true],
            'not for sale online, no stock' => [['AllowPurchase' => false, 'InternalItemID' => 'empty'], true],
            'out of season' => [['InternalItemID' => 'out-of-season'], true],
            'no price' => [['BasePrice' => 0], false],
            'no price, no stock' => [['BasePrice' => 0, 'InternalItemID' => 'empty'], false],
        ];
    }

    public function testFreeProductShowsItsPrice(): void
    {
        Config::modify()->set(Product::class, 'allow_zero_price', true);
        $product = $this->product(['BasePrice' => 0]);

        $this->assertSame('add', $product->SilverShopCard()->Action);
        $this->assertStringContainsString('0.00', $this->render($product));
    }

    public function testButtonCanBeTurnedOff(): void
    {
        Config::modify()->set(CardPart::class, 'show_button', false);

        $this->assertStringNotContainsString('silvershop-ui-button', $this->render($this->product()));
        $this->assertStringNotContainsString('silvershop-ui-button', $this->render($this->product([], [12, 15])));
    }

    public function testOldPriceAndUnit(): void
    {
        $html = (string) ArrayData::create([
            'Price' => DBField::create_field('Currency', 8),
            'OldPrice' => DBField::create_field('Currency', 10),
            'Unit' => 'kg',
        ])->renderWith('SilverShop/Storefront/Price');

        $this->assertMatchesRegularExpression('#8\.00</span>\s*<span class="silvershop-ui-price__unit">/ kg#', $html);
        $this->assertMatchesRegularExpression('#<s [^>]+><span [^>]+>Old price: </span>[^<]*10\.00</s>#', $html);
    }

    public function testGridLoadsTheStylesheets(): void
    {
        $products = ArrayList::create([$this->product()]);
        foreach ([true, false] as $css) {
            Requirements::clear();
            Config::modify()->set(CardPart::class, 'css', $css);
            $html = (string) ArrayData::create(['Products' => $products])
                ->renderWith('SilverShop/Storefront/Card/ProductGrid');
            $this->assertSame(1, substr_count($html, '<li class="silvershop-card'));

            $files = implode(' ', array_keys(Requirements::backend()->getCSS()));
            $this->assertSame($css, str_contains($files, 'parts/base/client/base.css'));
            $this->assertSame($css, str_contains($files, 'parts/card/client/card.css'));
        }
    }

    private function render(Product $product): string
    {
        return (string) $product->renderWith('SilverShop/Storefront/Card/ProductCard');
    }

    /**
     * A new copy, as a page that lists it gets: the card is worked out once per copy.
     *
     * @param array<string, mixed> $fields
     * @param array<int, float> $variations prices
     */
    private function product(array $fields = [], array $variations = []): Product
    {
        $product = Product::create($fields + ['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        // Product's default, which an array of fields leaves out.
        $product->AllowPurchase = $fields['AllowPurchase'] ?? true;
        $product->URLSegment = 'mug';
        $product->write();
        foreach ($variations as $number => $price) {
            $variation = Variation::create(['ProductID' => $product->ID, 'Price' => $price]);
            $variation->InternalItemID = 'v' . $number;
            $variation->write();
            $variation->publishSingle();
        }
        $product->publishSingle();

        return Product::get()->byID($product->ID);
    }
}
