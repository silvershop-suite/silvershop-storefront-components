<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Forms\AddProductForm;
use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\Model\Variation\Variation;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\EngravingStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\MeasureLineStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\MeasureOrderStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\MeasureStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\i18n\i18n;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * Sold by measure: the amount with its unit, what is read from it and what is refused.
 */
class ProductMeasureTest extends ProductTestCase
{
    private const FABRIC = ['unit' => 'm', 'precision' => 2, 'step' => 0.25, 'min' => 0.5, 'max' => 10.0];

    protected static $required_extensions = [
        Product::class => [StockStub::class, MeasureStub::class],
        Variation::class => [StockStub::class, MeasureStub::class],
        OrderItem::class => [MeasureLineStub::class],
        Order::class => [MeasureOrderStub::class],
        AddProductForm::class => [EngravingStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        MeasureStub::$rules = self::FABRIC;
        MeasureOrderStub::$calls = [];
    }

    protected function tearDown(): void
    {
        MeasureStub::$rules = null;
        parent::tearDown();
    }

    public function testAmountWithUnitAndLimits(): void
    {
        $this->product();

        $body = $this->body();
        $this->assertMatchesRegularExpression('#10\.00</span>\s*<span[^>]+__unit">/ m</span>#', $body);
        $this->assertStringContainsString('aria-label="Quantity (m)" type="text" name="Quantity" value="1"', $body);
        $this->assertStringContainsString('inputmode="decimal"', $body);
        $this->assertMatchesRegularExpression('#__unit" aria-hidden="true">m</span>#', $body);
        $this->assertStringContainsString('_hint">At least 0.5 m · At most 10 m · In steps of 0.25 m</p>', $body);

        $this->useComma();
        i18n::set_locale('nl_NL');
        $this->assertStringContainsString('Minimaal 0,5 m · Maximaal 10 m · In stappen van 0,25 m', $this->body());
    }

    public function testByThePieceNothingChanges(): void
    {
        MeasureStub::$rules = null;
        $this->product();

        $body = $this->body();
        $this->assertStringContainsString('type="number" name="Quantity"', $body);
        $this->assertStringNotContainsString('__unit', $body);
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', self::PAGE, '$default']);
        $this->product();

        $this->assertStringContainsString('id="AddProductForm_Form"', $this->body());
    }

    /**
     * @param array<string, mixed> $rules
     */
    #[DataProvider('amounts')]
    public function testReadsAndChecks(string $text, ?float $amount, string $error, array $rules = []): void
    {
        MeasureStub::$rules = $rules + self::FABRIC;
        $measure = Measure::of(Product::create());

        $this->assertSame($amount, $measure->read($text));
        $this->assertSame($error, $measure->error($amount));
    }

    /**
     * @return array<string, array{0: string, 1: float|null, 2: string, 3?: array<string, mixed>}>
     */
    public static function amounts(): array
    {
        $wrong = 'Fill in a number, like 1.25';
        $cheese = ['precision' => 3, 'step' => 0.001, 'min' => 0.1, 'max' => null];

        return [
            'comma' => ['1,5', 1.5, ''],
            'point' => ['1.5', 1.5, ''],
            'spaces' => [" 1,5\u{00A0}", 1.5, ''],
            'no whole number' => [',75', 0.75, ''],
            'whole' => ['10', 10.0, ''],
            'text' => ['two', null, $wrong],
            'with the unit' => ['2 m', null, $wrong],
            'negative' => ['-2', null, $wrong],
            'a thousand, or one' => ['1.000', null, $wrong],
            'both marks' => ['1.250,5', null, $wrong],
            'low' => ['0,25', 0.25, 'At least 0.5 m'],
            'zero' => ['0', 0.0, 'At least 0.5 m'],
            'high' => ['10,25', 10.25, 'At most 10 m'],
            'between two steps' => ['1,3', 1.3, 'In steps of 0.25 m'],
            'three decimals when it is sold like that' => ['1.250', 1.25, '', $cheese],
            'step that a computer cannot write' => ['0,3', 0.3, '', ['step' => 0.1, 'min' => 0.1]],
            'minimum that is not a step' => ['0,5', 0.5, 'At least 0.6 m', ['step' => 0.3]],
        ];
    }

    /**
     * @param array<string, mixed> $rules
     */
    #[DataProvider('starts')]
    public function testStart(array $rules, float $start, string $hint): void
    {
        MeasureStub::$rules = $rules + self::FABRIC;
        $measure = Measure::of(Product::create());

        $this->assertSame($start, $measure->start());
        $this->assertSame('', $measure->error($measure->start()));
        $this->assertSame($hint, $measure->hint());
    }

    /**
     * @return array<string, array{array<string, mixed>, float, string}>
     */
    public static function starts(): array
    {
        return [
            'one' => [['max' => null, 'min' => 0.25], 1.0, 'In steps of 0.25 m'],
            'the smallest step needs no words' => [['step' => 0.01, 'min' => 0.01, 'max' => null], 1.0, ''],
            'minimum' => [['min' => 2.5], 2.5, 'At least 2.5 m · At most 10 m · In steps of 0.25 m'],
            'less than one' => [['min' => 0.25, 'max' => 0.75], 0.25, 'At most 0.75 m · In steps of 0.25 m'],
            'close to one' => [['step' => 0.3, 'min' => 0.3, 'max' => null], 0.9, 'In steps of 0.3 m'],
            'no unit' => [['unit' => '', 'max' => null], 1.0, 'At least 0.5 · In steps of 0.25'],
        ];
    }

    public function testAdds(): void
    {
        $this->product();

        $this->send(['Quantity' => '1,5']);
        $this->assertSame(1.5, $this->cart()->Items()->first()->getQuantity());
        $this->send(['Quantity' => '0.75']);
        $this->assertSame(1, $this->cart()->Items()->count());
        $this->assertSame(2.25, $this->cart()->Items()->first()->getQuantity());
        // Whole ones for core and the stock, and added the first time: other modules save their part of a line then.
        $this->assertSame(['add 2', 'set 3'], MeasureOrderStub::$calls);

        $this->assertStringContainsString('Item has been added successfully', $this->body());
    }

    public function testAnswersTheScriptOfTheCart(): void
    {
        Config::modify()->set(CartPart::class, 'enabled', true);
        $this->product();

        $response = $this->send(['Quantity' => '2,5'], ['Accept' => 'application/json', 'X-Silvershop-Cart' => 'side']);
        $data = json_decode((string) $response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertSame('Mug', $data['added']);
    }

    public function testWrongAmountIsKeptAndExplained(): void
    {
        $this->product();

        $response = $this->send(['Quantity' => '1,3']);
        $this->assertStringEndsWith('#ProductMeasureForm_Form', $response->getHeader('Location'));
        $body = $this->body();
        $this->assertNull($this->cart());
        $this->assertStringContainsString('name="Quantity" value="1,3"', $body);
        $this->assertStringContainsString('aria-invalid="true"', $body);
        $this->assertMatchesRegularExpression('#_Quantity_error">In steps of 0\.25 m</p>#', $body);

        $this->send(['Quantity' => '']);
        $this->assertMatchesRegularExpression('#_Quantity_error">Fill in a number, like 1\.25</p>#', $this->body());
    }

    public function testMaximumCountsWhatIsInTheCart(): void
    {
        $this->product();
        $this->send(['Quantity' => '8']);
        $this->send(['Quantity' => '2,25']);

        $this->assertSame(8.0, $this->cart()->Items()->first()->getQuantity());
        $this->assertStringContainsString('At most 10 m. Already in the cart: 8 m', $this->body());
    }

    public function testNotMoreThanThereIs(): void
    {
        StockStub::$stock = ['fabric' => 2];
        $this->product(['InternalItemID' => 'fabric']);
        $this->send(['Quantity' => '2,25']);

        $this->assertNull($this->cart());
        $this->assertStringContainsString('silvershop-ui-message--bad', $this->body());
    }

    public function testFieldsOfOtherModulesComeAlong(): void
    {
        $this->product(['InternalItemID' => 'engraved-fabric']);

        $this->assertStringContainsString('name="Engraving"', $this->body());
        $this->send(['Quantity' => '1,5']);
        $this->assertNull($this->cart());
        $this->assertStringContainsString('name="Quantity" value="1,5"', $this->body());
        $this->send(['Quantity' => '1,5', 'Engraving' => 'Jo']);
        $this->assertSame(1, $this->cart()->Items()->count());
    }

    /**
     * The product page, the cart and the order say it in the same way: that of the prices.
     */
    public function testSameNotationFromPageToOrder(): void
    {
        $this->product(['InternalItemID' => 'fabric']);
        $this->assertSame('1.5', Measure::number(1.5));
        $this->useComma();
        MeasureStub::$rules = ['min' => 1.5] + self::FABRIC;
        $this->assertStringContainsString('name="Quantity" value="1,5"', $this->body());

        $this->send(['Quantity' => '1,5']);
        foreach (['page', 'side'] as $part) {
            $this->assertStringContainsString('type="text" name="quantitydecimal" value="1,5"', $this->cartPart($part));
        }
        // The checkout, and the page after it.
        $line = $this->cart()->Items()->first();
        $html = (string) $line->renderWith('SilverShop/Storefront/Checkout/CheckoutLine');
        $this->assertMatchesRegularExpression('#line__quantity">Quantity: 1,5\b#', $html);
        $line->Order()->update(['Status' => 'Unpaid'])->write();
        $html = (string) $line->renderWith('SilverShop/Storefront/Checkout/CheckoutLine', ['ShowUnitPrice' => true]);
        $this->assertMatchesRegularExpression('#line__quantity">Quantity: 1,5\b#', $html);
    }

    #[DataProvider('changes')]
    public function testChangeInTheCart(string $text, float $amount, string $error): void
    {
        $this->useComma();
        $this->product();
        $this->send(['Quantity' => '2']);
        $address = 'cart/measure/' . $this->cart()->Items()->first()->ID;
        Config::modify()->set(CartPart::class, 'enabled', true);

        $response = $this->get(
            $address . '?' . http_build_query(['quantitydecimal' => $text]),
            null,
            ['X-Silvershop-Cart' => 'side']
        );
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame([$error === '', $error], [$data['success'], $error === '' ? '' : $data['message']]);
        $this->assertSame($amount, $this->cart()->Items()->first()->getQuantity());
        $this->assertStringContainsString('value="' . Measure::number($amount) . '"', $data['fragments']['side']);
        $this->assertSame(1, $this->cart()->Items()->count());

        // Without the script: the cart page again, with the reason.
        $response = $this->post($address, ['quantitydecimal' => $text]);
        $this->assertSame(302, $response->getStatusCode());
        $body = (string) $this->get($response->getHeader('Location'))->getBody();
        $this->assertStringContainsString('value="' . Measure::number($amount) . '"', $body);
        $this->assertSame($error !== '', str_contains($body, 'role="status">' . $error . '</p>'));
    }

    /**
     * @return array<string, array{string, float, string}>
     */
    public static function changes(): array
    {
        return [
            'comma' => ['1,5', 1.5, ''],
            'point' => ['1.5', 1.5, ''],
            'less than one' => ['0,75', 0.75, ''],
            'below the minimum' => ['0,25', 2.0, 'At least 0,5 m'],
            'above the maximum' => ['11', 2.0, 'At most 10 m'],
            'between two steps' => ['1,3', 2.0, 'In steps of 0,25 m'],
            'not a number' => ['two', 2.0, 'Fill in a number, like 1,25'],
        ];
    }

    public function testOnlyTheVisitorChangesTheirOwnCart(): void
    {
        $this->product();
        $this->send(['Quantity' => '2']);
        Config::modify()->set(CartPart::class, 'enabled', true);
        $line = $this->cart()->Items()->first();

        $this->assertSame(404, $this->post('cart/measure/99999', ['quantitydecimal' => '3'])->getStatusCode());
        SecurityToken::enable();
        $link = $line->SilverShopMeasureLink();
        $address = 'cart/measure/' . $line->ID;
        $this->assertSame(400, $this->post($address, ['quantitydecimal' => '3'])->getStatusCode());
        $this->assertSame(2.0, $this->cart()->Items()->first()->getQuantity());
        $this->assertStringContainsString('?SecurityID=', $link);

        Config::modify()->set(CartPart::class, 'enabled', false);
        SecurityToken::disable();
        $this->assertSame(404, $this->post($address, ['quantitydecimal' => '3'])->getStatusCode());
    }

    private function useComma(): void
    {
        Config::modify()->set(ShopCurrency::class, 'decimal_delimiter', ',');
    }

    private function cartPart(string $name): string
    {
        Config::modify()->set(CartPart::class, 'enabled', true);
        $response = $this->get('cart/fragments', null, ['X-Silvershop-Cart' => $name]);
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        return $data['fragments'][$name];
    }

    public function testVariationsAreSoldPerWholeOne(): void
    {
        MeasureStub::$rules = ['min' => 1.5] + self::FABRIC;
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 15]]);

        $body = $this->body();
        $this->assertMatchesRegularExpression('#12\.00</span>\s*<span[^>]+__unit">/ m</span>#', $body);
        $this->assertMatchesRegularExpression('#name="Quantity" value="2"[^>]+min="2"[^>]+max="10"#', $body);
        $this->assertMatchesRegularExpression('#__unit" aria-hidden="true">m</span>#', $body);

        $this->send($this->choice('M') + ['Quantity' => 1]);
        $this->assertNull($this->cart());
        $this->assertStringContainsString('At least 1.5 m', $this->body());
        $this->send($this->choice('M') + ['Quantity' => 11]);
        $this->assertNull($this->cart());
        $this->assertStringContainsString('At most 10 m', $this->body());
        $this->send($this->choice('M') + ['Quantity' => 3]);
        $this->assertSame(3, $this->cart()->Items()->first()->getQuantity());
    }
}
