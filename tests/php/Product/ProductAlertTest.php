<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\AlertControllerStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\PageStub;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\DataObject;

/**
 * "Email me when it's back": for what is sold out, sent to the module, and its answer in the page.
 */
class ProductAlertTest extends ProductTestCase
{
    private const MODULE = 'SilverShop\StockAlerts\Control\StockAlertController';

    private const FORM = 'id="ProductAlertForm_SilverShopAlertForm"';

    protected static $required_extensions = [
        Product::class => [StockStub::class],
        Variation::class => [StockStub::class],
        ProductController::class => [PageStub::class],
    ];

    public static function setUpBeforeClass(): void
    {
        if (!class_exists(self::MODULE)) {
            class_alias(AlertControllerStub::class, self::MODULE);
        }
        parent::setUpBeforeClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        StockStub::$stock = ['empty' => 0, 'M' => 0];
        AlertControllerStub::$sent = [];
        AlertControllerStub::$answer = ['ok' => true, 'state' => 'pending', 'message' => 'Check your inbox'];
    }

    public function testForAProductThatIsSoldOut(): void
    {
        $this->logInWithPermission('ADMIN');
        $this->product(['InternalItemID' => 'empty']);

        $body = $this->body();
        $this->assertMatchesRegularExpression(
            '#-availability">Sold out</p>\s*<div[^>]+--below-button">\s*<form#',
            $body
        );
        $this->assertStringContainsString('data-silvershop-product-alert=""', $body);
        $this->assertMatchesRegularExpression(
            '#type="email" name="Email" id[^>]+required[^>]*autocomplete="email"#',
            $body
        );
        $this->assertStringNotContainsString('name="VariationID"', $body);
        // What the module's check for spam may need.
        $this->assertStringContainsString('name="Captcha" value="abc"', $body);
        // Nothing of who looks at the page.
        $this->assertDoesNotMatchRegularExpression('#name="Email" value=#', $body);
        $this->assertStringNotContainsString('@', $body);
    }

    public function testOnlyForWhatIsSoldOut(): void
    {
        $product = $this->product();
        $this->assertStringNotContainsString(self::FORM, $this->body());

        $product->update(['AllowPurchase' => false, 'InternalItemID' => 'empty'])->publishSingle();
        $this->assertStringNotContainsString(self::FORM, $this->body());

        $product->update(['AllowPurchase' => true])->publishSingle();
        $this->assertStringContainsString(self::FORM, $this->body());
        Config::modify()->merge(ProductPart::class, 'blocks', ['back-in-stock' => false]);
        $this->assertStringNotContainsString(self::FORM, $this->body());
    }

    public function testNotWithoutTheModuleOrWhenItIsOff(): void
    {
        $this->product(['InternalItemID' => 'empty']);
        Config::modify()->set('SilverShop\StockAlerts\Service\StockAlertService', 'back_in_stock_enabled', false);

        $this->assertStringNotContainsString(self::FORM, $this->body());
        $this->alert(['Email' => 'a@example.com']);
        $this->assertSame([], AlertControllerStub::$sent);
    }

    public function testForAVariation(): void
    {
        StockStub::$stock += ['L' => 0];
        $ids = $this->variations();

        $body = $this->body();
        $this->assertStringContainsString('data-silvershop-product-alert="waiting"', $body);
        preg_match_all('#<option value="(\d*)"[^>]*>([^<]+)</option>#', $body, $options);
        $this->assertEquals(
            ['' => 'Choose which one', $ids['M'] => 'M', $ids['L'] => 'L'],
            array_combine($options[1], $options[2])
        );
        // The script knows which one it is, only for those.
        $this->assertSame(2, substr_count($body, '&quot;id&quot;:'));
        $this->assertStringContainsString('&quot;id&quot;:' . $ids['M'], $body);

        $this->alert(['Email' => 'a@example.com']);
        $this->assertSame([], AlertControllerStub::$sent);
        $this->assertStringContainsString('_VariationID_error">Choose which one</p>', $this->body());

        $this->alert(['Email' => 'a@example.com', 'VariationID' => $ids['M']]);
        $this->assertSame($ids['M'], (int) AlertControllerStub::$sent[0]['VariationID']);
    }

    public function testWithoutTheScriptItDoesNotWait(): void
    {
        Config::modify()->set(ProductPart::class, 'js', false);
        $this->variations();

        $this->assertStringContainsString('data-silvershop-product-alert=""', $this->body());
    }

    public function testSendsToTheModuleAndShowsItsAnswer(): void
    {
        $product = $this->product(['InternalItemID' => 'empty']);

        $response = $this->alert(['Email' => 'a@example.com', 'website' => 'spam', 'Type' => 'PriceDrop']);
        $this->assertStringEndsWith('/mug#ProductAlertForm_SilverShopAlertForm', $response->getHeader('Location'));
        $sent = AlertControllerStub::$sent[0];
        $this->assertSame('a@example.com', $sent['email']);
        $this->assertSame((int) $product->ID, (int) $sent['ProductID']);
        $this->assertSame('BackInStock', $sent['Type']);
        $this->assertSame('spam', $sent['website']);
        $this->assertStringContainsString('application/json', $sent['accept']);
        $this->assertTrue($sent['hasSession']);

        $body = $this->body();
        // Still to confirm, so not the colour of done; and nothing left to fill in.
        $this->assertStringContainsString('<p class="silvershop-ui-message" role="status">Check your inbox</p>', $body);
        $this->assertStringNotContainsString('name="Email"', $body);
        $this->assertStringNotContainsString('a@example.com', $body);
        $this->assertStringContainsString('name="Email"', $this->body());

        AlertControllerStub::$answer = ['ok' => true, 'state' => 'confirmed', 'message' => 'Done'];
        $this->alert(['Email' => 'a@example.com']);
        $this->assertStringContainsString('silvershop-ui-message--good" role="status">Done</p>', $this->body());
    }

    public function testErrorsAreAtTheField(): void
    {
        $this->product(['InternalItemID' => 'empty']);

        $this->alert(['Email' => 'nobody']);
        $this->assertSame([], AlertControllerStub::$sent);
        $body = $this->body();
        $this->assertMatchesRegularExpression('#aria-invalid="true" aria-describedby="\w+_Email_error"#', $body);
        $this->assertStringContainsString('name="Email" value="nobody"', $body);

        AlertControllerStub::$answer = ['ok' => false, 'state' => 'throttled', 'message' => 'Wait a little'];
        $this->alert(['Email' => 'a@example.com']);
        $this->assertStringContainsString('_Email_error">Wait a little</p>', $this->body());
    }

    public function testAnswersTheScript(): void
    {
        $this->product(['InternalItemID' => 'empty']);
        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        $answer = json_decode((string) $this->alert(['Email' => 'a@example.com'], $headers)->getBody(), true);
        $this->assertSame(['message' => 'Check your inbox', 'type' => 'info'], $answer);
        AlertControllerStub::$answer = ['ok' => false, 'state' => 'throttled', 'message' => 'Wait a little'];
        $answer = json_decode((string) $this->alert(['Email' => 'a@example.com'], $headers)->getBody(), true);
        $this->assertSame(['Email' => 'Wait a little'], array_column($answer, 'message', 'fieldName'));
    }

    public function testNothingIsLeftOfAnEarlierTry(): void
    {
        $this->product(['InternalItemID' => 'empty']);
        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
        foreach (['a@example.com', 'still nobody'] as $email) {
            $this->alert(['Email' => 'nobody']);
            $this->alert(['Email' => $email], $headers);
            $body = $this->body();
            $this->assertStringNotContainsString('aria-invalid', $body);
            $this->assertStringNotContainsString('nobody', $body);
        }
    }

    public function testSentWhenItIsJustBack(): void
    {
        $ids = $this->variations();
        StockStub::$stock = ['M' => 3];
        $this->alert(['Email' => 'a@example.com', 'VariationID' => $ids['M']]);

        $this->assertSame([], AlertControllerStub::$sent);
        $this->assertNotSame('', $this->body());
    }

    /**
     * @return array<string, int> ID by name
     */
    private function variations(): array
    {
        $product = $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12], 'L' => ['Price' => 12]]);

        return array_map(intval(...), $product->Variations()->map('InternalItemID', 'ID')->toArray());
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    private function alert(array $data, array $headers = []): HTTPResponse
    {
        DataObject::flush_and_destroy_cache();

        return $this->post('mug/SilverShopAlertForm', $data + ['action_notify' => 1], $headers + ['Referer' => '/mug']);
    }
}
