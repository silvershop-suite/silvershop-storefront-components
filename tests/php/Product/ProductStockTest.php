<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverStripe\ORM\DataObject;
use SilverStripe\View\SSViewer;

/**
 * Who wants more than there are (silvershop/stock) hears how many there are, not that the product can't be purchased.
 */
class ProductStockTest extends ProductTestCase
{
    public function testMoreThanThereAre(): void
    {
        StockStub::$stock = ['mug' => 5];
        $this->product(['InternalItemID' => 'mug']);

        $this->send(['Quantity' => 6]);
        $this->assertNull($this->cart());
        $this->assertStringContainsString('role="alert">Only 5 left</p>', $this->body());

        $this->send(['Quantity' => 4]);
        $this->assertSame(4, $this->quantity());
        // Together with what is in the cart already.
        $this->send(['Quantity' => 2]);
        $this->assertSame(4, $this->quantity());
        $this->assertStringContainsString('role="alert">Only 5 left</p>', $this->body());
    }

    public function testWhatOthersHaveInTheirCartIsNotLeft(): void
    {
        StockStub::$stock = ['M' => 5];
        StockStub::$inCarts = ['M' => 4];
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);

        $this->send($this->choice('M') + ['Quantity' => 2]);
        $this->assertNull($this->cart());
        $this->assertStringContainsString('role="alert">Only 1 left</p>', $this->body());
        // Nobody keeps the stock of this one.
        $this->send($this->choice('S') + ['Quantity' => 20]);
        $this->assertSame(20, $this->quantity());
    }

    public function testInTheCart(): void
    {
        StockStub::$stock = ['mug' => 5];
        $this->product(['InternalItemID' => 'mug']);
        $this->send(['Quantity' => 4]);

        $this->assertSame('Only 5 left', $this->change(6));
        $this->assertSame(4, $this->quantity());
        $this->assertStringNotContainsString('left', $this->change(5));
        $this->assertSame(5, $this->quantity());
    }

    /**
     * From a page or card that was opened while there still were some.
     */
    public function testSoldOutMeanwhile(): void
    {
        StockStub::$stock = ['mug' => 0];
        $this->assertSame('Sold out', $this->add($this->product(['InternalItemID' => 'mug']), 1));
        $this->assertNull($this->cart());
    }

    public function testOtherReasonsKeepCoresMessage(): void
    {
        StockStub::$stock = ['mug' => 5];
        $product = $this->product(['InternalItemID' => 'mug', 'AllowPurchase' => false]);
        $this->assertStringContainsString('cannot be purchased', $this->add($product, 6));
    }

    public function testCoresMessageWhileThePartsAreOff(): void
    {
        StockStub::$stock = ['mug' => 5];
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $product = $this->product(['InternalItemID' => 'mug']);
        $this->assertStringContainsString('cannot be purchased', $this->add($product, 6));
    }

    private function quantity(): int
    {
        return (int) $this->cart()?->Items()->first()?->Quantity;
    }

    private function add(Product $product, int $quantity): string
    {
        ShoppingCart::singleton()->add($product, $quantity);

        return (string) ShoppingCart::singleton()->getMessage();
    }

    /**
     * Another quantity in the cart, and what the cart says about it.
     */
    private function change(int $quantity): string
    {
        DataObject::flush_and_destroy_cache();
        $cart = ShoppingCart::singleton();
        $cart->updateOrderItemQuantity($this->cart()->Items()->first(), $quantity);

        return (string) $cart->getMessage();
    }
}
