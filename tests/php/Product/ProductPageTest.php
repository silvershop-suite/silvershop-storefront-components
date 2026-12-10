<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Discounts\Page\GiftVoucherProduct;
use SilverShop\Page\CartPageController;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Config\Config;
use SilverStripe\View\SSViewer;

/**
 * The product page: what each kind of product shows, adding it, and what the part leaves alone.
 */
class ProductPageTest extends ProductTestCase
{
    public function testFollowsTheThemes(): void
    {
        $this->assertTrue(ProductPart::isEnabled());
        SSViewer::set_themes(['$public', '$default']);
        $this->assertFalse(ProductPart::isEnabled());
        Config::modify()->set(ProductPart::class, 'enabled', true);
        $this->assertTrue(ProductPart::isEnabled());
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $this->product(['Content' => '<p>Text</p>'], ['S' => ['Price' => 12], 'M' => ['Price' => 15]]);

        $body = $this->body();
        $this->assertStringContainsString('class="silvershop-product__title"', $body);
        $this->assertMatchesRegularExpression('/<select name="ProductAttributes\[\d+\]"/', $body);
        $this->assertStringContainsString('name="VariationOptions"', $body);
        $this->assertStringContainsString('min="0"', $body);
        $this->assertStringNotContainsString('parts/product', $body);
        $this->assertStringNotContainsString('silvershop-product-page', $body);
        $this->assertStringNotContainsString('silvershop-product-form', $body);
        // The site's own form template, not the one of our old product page.
        $this->assertStringContainsString('<fieldset>', $body);
        $this->assertStringNotContainsString('pdp__', $body);
        $this->assertStringNotContainsString('qty__', $body);

        $this->send($this->choice('M') + ['Quantity' => 2]);
        $this->assertSame(2, (int) $this->cart()->Items()->first()->Quantity);
    }

    /**
     * The old product page and quick view (the storefront theme) still show the form with their own template.
     */
    #[DataProvider('oldIncludes')]
    public function testOldTemplatesKeepTheirForm(string $include): void
    {
        SSViewer::set_themes(['$public', '$default']);
        $controller = ProductController::create($this->product());
        $controller->setRequest(Controller::curr()->getRequest());

        $html = (string) $controller->renderWith('SilverShop/Storefront/Includes/Product/' . $include);
        $this->assertStringContainsString('class="pdp__actions"', $html);
        $this->assertStringContainsString('class="qty__btn"', $html);
        $this->assertSame(1, substr_count($html, 'name="Quantity"'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function oldIncludes(): array
    {
        return ['product page' => ['BuyBox'], 'quick view' => ['QuickView']];
    }

    public function testSimpleProduct(): void
    {
        $this->product([
            'Title' => 'Mug "XL" <b>',
            'Content' => '<p>All about it</p>',
            'InternalItemID' => 'MUG-1',
            'Model' => 'Blue line',
        ]);

        $body = $this->body();
        $this->assertStringContainsString('__title">Mug &quot;XL&quot; &lt;b&gt;</h1>', $body);
        $this->assertStringContainsString('10.00</span>', $body);
        $this->assertStringNotContainsString('price__from', $body);
        $this->assertMatchesRegularExpression('#<h2[^>]*>Product details</h2>\s*<div[^>]*><p>All about it</p>#', $body);
        $this->assertStringContainsString('data-silvershop-product-code>MUG-1</dd>', $body);
        $this->assertStringContainsString('<dd>Blue line</dd>', $body);
        $this->assertMatchesRegularExpression('/<button[^>]+name="action_addtocart"[^>]*>Add to cart</', $body);
        $this->assertMatchesRegularExpression('/type="number" name="Quantity" value="1"[^>]+min="1"/', $body);
        foreach (['base/client/base.css', 'product/client/product.css', 'product/client/product.js'] as $file) {
            $this->assertStringContainsString('parts/' . $file, $body);
        }
        $this->assertStringNotContainsString('css/product.css', $body);
        $this->assertStringNotContainsString('silvershop-sidebar', $body);
        $this->assertStringNotContainsString('data-silvershop-product-variations', $body);
    }

    public function testNothingIsLeftOfWhatAProductDoesNotHave(): void
    {
        $this->product();

        $body = $this->body();
        $this->assertStringContainsString('silvershop-product-images__placeholder', $body);
        $this->assertStringNotContainsString('<h2', $body);
        $this->assertStringNotContainsString('silvershop-product-code', $body);
        $this->assertStringNotContainsString('<dialog', $body);
        $this->assertStringNotContainsString('silvershop-product-form__fields', $body);
        $this->assertStringNotContainsString('silvershop-product-availability', $body);
    }

    public function testTakesTheWidthOfTheSite(): void
    {
        $this->product();
        $this->assertStringContainsString('silvershop-ui silvershop-product-page container"', $this->body());
        Config::modify()->set(ComponentsTemplateGlobals::class, 'container_class', 'container-xl');
        $this->assertStringContainsString('silvershop-product-page container-xl"', $this->body());
    }

    public function testStylesheetAndScriptCanBeTurnedOff(): void
    {
        Config::modify()->set(ProductPart::class, 'css', false);
        Config::modify()->set(ProductPart::class, 'js', false);
        $this->product();

        $body = $this->body();
        $this->assertStringNotContainsString('parts/product/client', $body);
        // Plus and minus do nothing without it.
        $this->assertStringNotContainsString('data-silvershop-product-step', $body);
        $this->assertStringContainsString('name="Quantity"', $body);
    }

    public function testTaxNoteIsThatOfTheCart(): void
    {
        $this->product();
        $this->assertStringNotContainsString('VAT', $this->body());
        Config::modify()->set(CartPart::class, 'tax_note', 'included');
        $this->assertStringContainsString('VAT included', $this->body());
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('cannotBeBought')]
    public function testCannotBeBought(array $fields, string $text, bool $hasPrice): void
    {
        StockStub::$stock = ['empty' => 0];
        $this->product($fields);

        $body = $this->body();
        $this->assertMatchesRegularExpression('#<p class="silvershop-product-availability">' . $text . '</p>#', $body);
        $this->assertStringNotContainsString('<form', $body);
        $this->assertSame($hasPrice, str_contains($body, '10.00'));
        $this->assertSame($text === 'Sold out', str_contains($body, 'silvershop-product-images__badge'));
        $this->assertSame($text === 'Sold out', str_contains($body, 'Sold out'));
    }

    /**
     * @return array<string, array{array<string, mixed>, string, bool}>
     */
    public static function cannotBeBought(): array
    {
        $notForSale = 'Can(&\#039;|\')t be ordered online';

        return [
            'sold out' => [['InternalItemID' => 'empty'], 'Sold out', true],
            'not for sale online' => [['AllowPurchase' => false], $notForSale, true],
            'not for sale online, no stock' => [
                ['AllowPurchase' => false, 'InternalItemID' => 'empty'],
                $notForSale,
                true,
            ],
            'out of season' => [['InternalItemID' => 'out-of-season'], $notForSale, true],
            'no price' => [['BasePrice' => 0], $notForSale, false],
            'a choice of variations it does not have' => [['InternalItemID' => 'own-form'], $notForSale, true],
        ];
    }

    public function testAddsWithAndWithoutTheCartPart(): void
    {
        $this->product();

        $response = $this->send(['Quantity' => 2]);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/mug#AddProductForm_Form', (string) $response->getHeader('Location'));
        $this->assertSame(2, (int) $this->cart()->Items()->first()->Quantity);
        $body = $this->body();
        $this->assertMatchesRegularExpression('#--good" role="status">[^<]+<a[^>]+href="/cart">View cart</a>#', $body);
        $this->assertStringNotContainsString('--good', $this->body());

        Config::modify()->set(CartPart::class, 'enabled', true);
        $this->assertStringContainsString('data-silvershop-cart-add="true"', $this->body());
        $answer = $this->send([], ['Accept' => 'application/json', 'X-Silvershop-Cart' => 'side']);
        $data = json_decode((string) $answer->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($data['success']);
        $this->assertSame('Mug', $data['added']);
        $this->assertSame(3, $data['count']);
    }

    public function testNothingIsLeftOfATryBeforeTheScriptSentItAgain(): void
    {
        Config::modify()->set(CartPart::class, 'enabled', true);
        $this->product();
        foreach ([1, 0] as $quantity) {
            $this->send(['Quantity' => 0]);
            $headers = ['X-Requested-With' => 'XMLHttpRequest', 'X-Silvershop-Cart' => 'side'];
            $this->send(['Quantity' => $quantity], $headers + ['Accept' => 'application/json']);
            $this->assertStringNotContainsString('Choose at least 1</p>', $this->body());
        }
    }

    public function testShopThatGoesToTheCartKeepsDoingThat(): void
    {
        Config::modify()->set(CartPageController::class, 'direct_to_cart_page', true);
        $this->product();

        $this->assertStringEndsWith('/cart', (string) $this->send()->getHeader('Location'));
    }

    public function testZeroDoesNotRemoveWhatIsInTheCart(): void
    {
        $this->product();
        $this->send(['Quantity' => 2]);
        $this->body();

        $this->send(['Quantity' => 0]);
        $this->assertSame(2, (int) $this->cart()->Items()->first()->Quantity);
        $this->assertMatchesRegularExpression('#"silvershop-ui-error[^>]+>Choose at least 1</p>#', $this->body());
    }

    public function testFieldOfAnotherModule(): void
    {
        $this->product(['InternalItemID' => 'engraved']);

        $body = $this->body();
        $this->assertMatchesRegularExpression('#<label for="(\w+)">Name</label>\s*<input[^>]+id="\1"#', $body);
        $this->assertMatchesRegularExpression('#name="Engraving"[^>]+required[^>]+aria-describedby="\w+_hint"#', $body);
        $this->assertMatchesRegularExpression('#id="\w+_hint">At most 12 letters#', $body);

        // The script says the same as the server.
        $this->assertStringContainsString('data-silvershop-product-missing="&quot;Name&quot; is required"', $body);

        $this->send();
        $this->assertNull($this->cart());
        $body = $this->body();
        $this->assertMatchesRegularExpression(
            '#name="Engraving"[^>]+aria-invalid="true"[^>]+aria-describedby="\w+_error \w+_hint"#',
            $body
        );
        $this->assertSame(1, preg_match_all('#_error">&quot;Name&quot; is required</p>#', $body));

        // What was filled in stays when something else is wrong.
        $this->send(['Engraving' => 'Ada', 'Quantity' => 0]);
        $this->assertMatchesRegularExpression('#name="Engraving" value="Ada"#', $this->body());
    }

    public function testAmountOfAGiftVoucherIsANumber(): void
    {
        $fields = ['Title' => 'Voucher', 'BasePrice' => 25, 'VariableAmount' => true, 'MinimumAmount' => 10];
        $this->product($fields, [], GiftVoucherProduct::class);

        $body = $this->body();
        $this->assertMatchesRegularExpression('#type="number" name="UnitPrice" value="25.00"[^>]+min="10.00"#', $body);
        $this->assertStringContainsString('step="0.01"', $body);
        $this->assertMatchesRegularExpression('#_hint">At least [^<]*10\.00#', $body);
        // The customer says what it costs.
        $this->assertStringNotContainsString('silvershop-product-price', $body);

        $this->send(['UnitPrice' => '5']);
        $this->assertNull($this->cart());
        $this->assertMatchesRegularExpression('#name="UnitPrice" value="5.00"[^>]+aria-invalid="true"#', $this->body());

        $this->send(['UnitPrice' => '25.50']);
        $this->assertSame(25.5, (float) $this->cart()->Items()->first()->UnitPrice);
    }

    public function testDataForSearchEngines(): void
    {
        $this->product(['InternalItemID' => 'mug', 'Content' => '<p>Blue & "big"</p>']);

        $body = $this->body();
        $this->assertStringContainsString('itemtype="https://schema.org/Offer"', $body);
        $this->assertStringContainsString('itemprop="price" content="10.00"', $body);
        $this->assertMatchesRegularExpression('/itemprop="priceCurrency" content="[A-Z]{3}"/', $body);
        $this->assertStringContainsString('content="Blue &amp; &quot;big&quot;"', $body);
        $this->assertMatchesRegularExpression('#itemprop="url" href="https?://[^"]+/mug"#', $body);
        // Nobody keeps the stock, so nothing is said about it.
        $this->assertStringNotContainsString('availability', $body);

        StockStub::$stock = ['mug' => 3];
        $this->assertStringContainsString('href="https://schema.org/InStock"', $this->body());
        StockStub::$stock = ['mug' => 0];
        $this->assertStringContainsString('href="https://schema.org/SoldOut"', $this->body());

        Config::modify()->set(ProductPart::class, 'structured_data', false);
        $this->assertStringNotContainsString('itemprop', $this->body());
    }

    public function testNoDataForSearchEnginesWhenItIsNotForSale(): void
    {
        $this->product(['AllowPurchase' => false]);
        $this->assertStringNotContainsString('itemprop', $this->body());
    }
}
