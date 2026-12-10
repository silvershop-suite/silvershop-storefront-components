<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Order;
use SilverShop\Model\Variation\AttributeType;
use SilverShop\Model\Variation\AttributeValue;
use SilverShop\Model\Variation\Variation;
use SilverShop\Page\CartPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\ProductModulesStub;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\EngravingStub;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * A shop with the product part on, and products to open in it.
 */
abstract class ProductTestCase extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    protected const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    protected static $required_extensions = [
        Product::class => [StockStub::class, ProductModulesStub::class],
        Variation::class => [StockStub::class],
        AddProductForm::class => [EngravingStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        ShoppingCart::singleton()->clear();
        StockStub::$stock = [];
        StockStub::$inCarts = [];
        SSViewer::set_themes(['$public', ProductPart::THEME, self::PAGE, '$default']);

        $cart = CartPage::create(['Title' => 'Cart', 'URLSegment' => 'cart']);
        $cart->write();
        $cart->publishSingle();
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, array<string, mixed>> $variations "S Red" => its fields; the words are the values of Size
     *     and Colour
     * @param class-string<Product> $class
     */
    protected function product(array $fields = [], array $variations = [], string $class = Product::class): Product
    {
        $product = $class::create($fields + ['Title' => 'Mug', 'URLSegment' => 'mug', 'BasePrice' => 10]);
        // Product's default, which an array of fields leaves out.
        $product->AllowPurchase = $fields['AllowPurchase'] ?? true;
        $product->write();
        foreach ($variations as $name => $variationFields) {
            $variation = Variation::create($variationFields + ['ProductID' => $product->ID, 'InternalItemID' => $name]);
            $variation->write();
            foreach (explode(' ', $name) as $position => $value) {
                $type = AttributeType::find_or_make(['Size', 'Colour'][$position]);
                $product->VariationAttributeTypes()->add($type);
                $variation->AttributeValues()->add($this->value($type, $value));
            }
            $variation->publishSingle();
        }
        $product->publishSingle();

        return $product;
    }

    protected function value(AttributeType $type, string $name): AttributeValue
    {
        $value = AttributeValue::get()->filter(['TypeID' => $type->ID, 'Value' => $name])->first()
            ?? AttributeValue::create(['TypeID' => $type->ID, 'Value' => $name]);
        $value->write();

        return $value;
    }

    /**
     * What the form sends for these choices ("S Red").
     *
     * @return array<string, mixed>
     */
    protected function choice(string $name): array
    {
        $values = [];
        foreach (array_filter(explode(' ', $name)) as $value) {
            $value = AttributeValue::get()->filter('Value', $value)->first();
            $values[$value->TypeID] = $value->ID;
        }

        return ['ProductAttributes' => $values];
    }

    protected function body(string $url = 'mug'): string
    {
        // A new product object, as in a request of its own.
        DataObject::flush_and_destroy_cache();
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    protected function send(array $data = [], array $headers = []): HTTPResponse
    {
        DataObject::flush_and_destroy_cache();

        return $this->post(
            'mug/Form',
            $data + ['Quantity' => 1, 'action_addtocart' => 1],
            $headers + ['Referer' => '/mug']
        );
    }

    protected function cart(): ?Order
    {
        $order = ShoppingCart::curr();

        return $order && $order->Items()->exists() ? $order : null;
    }
}
