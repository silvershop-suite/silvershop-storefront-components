<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Model\Variation\AttributeType;
use SilverShop\StorefrontComponents\Cart\CartPart;
use SilverShop\StorefrontComponents\Product\ProductPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverStripe\Core\Config\Config;
use SilverStripe\i18n\i18n;

/**
 * Choosing a size or colour: what the page offers, what the script gets to know, and what the server refuses.
 */
class ProductChoicesTest extends ProductTestCase
{
    public function testOneOptionShowsPricesAndSoldOutInTheChoice(): void
    {
        StockStub::$stock = ['M' => 0];
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12], 'XL' => ['Price' => 15]]);

        $body = $this->body();
        $this->assertMatchesRegularExpression('#<fieldset[^>]+role="radiogroup"[^>]*>\s*<legend[^>]*>Size<#', $body);
        $this->assertSame(['S 12.00', 'M Sold out', 'XL 15.00'], $this->chips($body));
        $radio = '/type="radio" name="ProductAttributes\[\d+\]"[^>]+ required>/';
        $this->assertSame(3, preg_match_all($radio, $body));
        $this->assertStringNotContainsString(' checked', $body);
        $this->assertSame(1, substr_count($body, 'silvershop-ui-chip--off'));
        $this->assertMatchesRegularExpression(
            '#"from">\s*<p[^>]*>\s*<span[^>]+>From</span>\s*<span[^>]+>[^<]*12\.00#',
            $body
        );
        $this->assertStringContainsString('data-silvershop-product-price="exact" hidden', $body);
        $this->assertStringNotContainsString('name="VariationOptions"', $body);
    }

    public function testSamePricesAreNotRepeatedInTheChoice(): void
    {
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);

        $body = $this->body();
        $this->assertSame(['S', 'M'], $this->chips($body));
        $this->assertStringNotContainsString('From', $body);
        $this->assertStringNotContainsString('data-silvershop-product-price="exact"', $body);
    }

    public function testScriptKnowsEachVariation(): void
    {
        StockStub::$stock = ['S Red' => 0];
        $this->product([], [
            'S Red' => ['Price' => 12],
            'S Blue' => ['Price' => 12],
            'M Red' => ['Price' => 15],
            // Sells for the product's price.
            'M Blue' => ['Price' => 0],
        ]);

        $variations = $this->data($this->body())['variations'];
        $this->assertSame(['S Red', 'S Blue', 'M Red', 'M Blue'], array_column($variations, 'code'));
        $this->assertEquals([12, 12, 15, 10], array_column($variations, 'amount'));
        $this->assertStringEndsWith('10.00', $variations[3]['price']);
        $this->assertSame(['S Red'], array_column(array_filter($variations, $this->isSoldOut(...)), 'code'));
        foreach ($variations as $row) {
            $this->assertEqualsCanonicalizing(
                array_values($this->choice($row['code'])['ProductAttributes']),
                $row['values']
            );
        }
        // With two options a price belongs to both.
        $this->assertSame(['S', 'M', 'Red', 'Blue'], $this->chips($this->body()));
    }

    public function testVariationsWithoutAPriceOfTheirOwn(): void
    {
        $this->product([], ['S' => ['Price' => 0], 'M' => ['Price' => 0]]);

        $this->assertSame(['S', 'M'], $this->chips($this->body()));
        $this->send($this->choice('M'));
        $this->assertSame('M', $this->cart()->Items()->first()->ProductVariation()->InternalItemID);
        $this->assertSame(10.0, (float) $this->cart()->Items()->first()->UnitPrice());
    }

    public function testWhatCannotBeChosen(): void
    {
        $product = $this->product(['BasePrice' => 0], [
            'S Red' => ['Price' => 12],
            // No price at all, and no colour.
            'M Red' => ['Price' => 0],
            'L' => ['Price' => 12],
        ]);
        $product->VariationAttributeTypes()->add(AttributeType::find_or_make('Material'));

        $this->assertSame(['S', 'Red'], $this->chips($this->body()));
        $this->assertStringNotContainsString('Material', $this->body());
    }

    public function testOnlyValueIsChosenAlready(): void
    {
        $this->product(['InternalItemID' => 'mug'], ['S' => ['Price' => 12]]);

        $body = $this->body();
        $this->assertMatchesRegularExpression('/type="radio"[^>]+ required checked>/', $body);
        $this->assertStringContainsString('12.00', $body);
        $this->assertStringNotContainsString('From', $body);
        $this->assertStringContainsString('data-silvershop-product-code>S</dd>', $body);
    }

    public function testTooLongAnEngravingIsRefusedAndKept(): void
    {
        $this->product(['InternalItemID' => 'engraved'], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);
        $this->send($this->choice('M') + ['Engraving' => 'Much longer than a mug is']);

        $this->assertNull($this->cart());
        $body = $this->body();
        $this->assertMatchesRegularExpression('#name="Engraving" value="Much longer than a mug is"#', $body);
        $this->assertMatchesRegularExpression('#_Engraving_error">[^<]*12[^<]*</p>#', $body);
        $this->assertSame(1, preg_match_all('/type="radio"[^>]+ checked>/', $body));
    }

    public function testValuesAreInTheOrderOfTheShop(): void
    {
        $this->product([], ['M' => ['Price' => 12], 'L' => ['Price' => 12], 'S' => ['Price' => 12]]);
        $this->assertSame(['M', 'L', 'S'], $this->chips($this->body()));

        foreach (['S', 'M', 'L'] as $sort => $name) {
            $value = $this->value(AttributeType::find_or_make('Size'), $name);
            $value->Sort = $sort + 1;
            $value->write();
        }
        $this->assertSame(['S', 'M', 'L'], $this->chips($this->body()));
    }

    public function testManyValuesAreAList(): void
    {
        Config::modify()->set(ProductPart::class, 'max_buttons', 2);
        StockStub::$stock = ['M' => 0];
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12], 'L' => ['Price' => 15]]);

        $body = $this->body();
        $this->assertStringNotContainsString('type="radio"', $body);
        preg_match('#<label[^>]+for="(\w+)">Size</label>.*?<select[^>]+id="\1" required.*?</select>#s', $body, $list);
        preg_match_all('#<option value="(\d*)">(.*?)</option>#', $list[0], $options);
        $this->assertSame('', $options[1][0]);
        $this->assertSame('Choose your size', $options[2][0]);
        $this->assertMatchesRegularExpression('/^S &ndash; .*12\.00$/', $options[2][1]);
        $this->assertSame('M &ndash; Sold out', $options[2][2]);

        $this->send($this->choice('L'));
        $this->assertSame('L', $this->cart()->Items()->first()->ProductVariation()->InternalItemID);
    }

    /**
     * @param array<int, string> $errors
     */
    #[DataProvider('incompleteChoices')]
    public function testIncompleteChoiceIsRefused(string $choice, array $errors, string $checked): void
    {
        $this->product([], ['S Red' => ['Price' => 12], 'M Red' => ['Price' => 15], 'M Blue' => ['Price' => 15]]);

        $response = $this->send($this->choice($choice));
        $this->assertNull($this->cart());
        $this->assertStringEndsWith('/mug#VariationForm_Form', (string) $response->getHeader('Location'));

        $body = $this->body();
        preg_match_all('#<p class="silvershop-ui-error" id="(\w+)"[^>]*choice-error>([^<]+)</p>#', $body, $shown);
        $this->assertSame($errors, $shown[2]);
        foreach ($shown[1] as $id) {
            $this->assertStringContainsString('aria-invalid="true" aria-describedby="' . $id . '"', $body);
        }
        $this->assertSame($checked === '' ? 0 : 1, substr_count($body, ' required checked>'));
        $this->assertStringNotContainsString('silvershop-ui-message', $body);
    }

    /**
     * @return array<string, array{string, array<int, string>, string}>
     */
    public static function incompleteChoices(): array
    {
        return [
            'nothing' => ['', ['Choose your size', 'Choose your colour'], ''],
            'only a size' => ['M', ['Choose your colour'], 'M'],
            'only a colour' => ['Red', ['Choose your size'], 'Red'],
        ];
    }

    public function testScriptGetsTheRefusalToo(): void
    {
        Config::modify()->set(CartPart::class, 'enabled', true);
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 15]]);

        $headers = [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-Silvershop-Cart' => 'side',
        ];
        $messages = json_decode((string) $this->send([], $headers)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(['Choose your size'], array_column($messages, 'message'));

        $answer = $this->send($this->choice('M'), $headers);
        $data = json_decode((string) $answer->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($data['success']);
        $this->assertSame('M', $this->cart()->Items()->first()->ProductVariation()->InternalItemID);
    }

    public function testSoldOutAndMissingCombinationsAreRefused(): void
    {
        StockStub::$stock = ['S Red' => 0];
        $this->product([], ['S Red' => ['Price' => 12], 'M Red' => ['Price' => 15], 'M Blue' => ['Price' => 15]]);

        $this->send($this->choice('S Red'));
        $this->assertNull($this->cart());
        $body = $this->body();
        $this->assertMatchesRegularExpression('#--bad" role="alert">This choice is sold out</p>#', $body);
        $this->assertSame(2, substr_count($body, ' required checked>'));
        // The customer can make another choice, also without a script.
        $this->assertStringContainsString('name="action_addtocart"', $body);

        $this->send($this->choice('S Blue'));
        $this->assertNull($this->cart());
        $this->assertStringContainsString('role="alert">This product is not available with', $this->body());
    }

    public function testValueOfAnotherProductIsRefused(): void
    {
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);
        $type = AttributeType::find_or_make('Size');
        $this->send(['ProductAttributes' => [$type->ID => $this->value($type, 'XXL')->ID]]);
        $this->assertNull($this->cart());
    }

    public function testRequiredFieldOfAnotherModuleIsCheckedWithVariations(): void
    {
        $this->product(['InternalItemID' => 'engraved'], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);

        $this->send($this->choice('M'));
        $this->assertNull($this->cart());
        $body = $this->body();
        $this->assertStringContainsString('_error">&quot;Name&quot; is required</p>', $body);
        $this->assertSame(1, substr_count($body, ' required checked>'));

        $this->send($this->choice('M') + ['Engraving' => 'Ada']);
        $this->assertSame('M', $this->cart()->Items()->first()->ProductVariation()->InternalItemID);
    }

    public function testAllSoldOut(): void
    {
        StockStub::$stock = ['S' => 0, 'M' => 0];
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 15]]);

        $body = $this->body();
        $this->assertStringNotContainsString('<form', $body);
        $this->assertMatchesRegularExpression('#silvershop-product-availability">Sold out<#', $body);
        $this->assertStringContainsString('From', $body);
    }

    public function testDataForSearchEnginesHasTheLowestAndHighestPrice(): void
    {
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 15]]);

        $body = $this->body();
        $this->assertStringContainsString('schema.org/AggregateOffer', $body);
        $this->assertStringContainsString('itemprop="lowPrice" content="12.00"', $body);
        $this->assertStringContainsString('itemprop="highPrice" content="15.00"', $body);
        $this->assertStringContainsString('itemprop="offerCount" content="2"', $body);
    }

    #[DataProvider('languages')]
    public function testOptionInASentence(string $locale, string $label, string $message): void
    {
        i18n::set_locale($locale);
        $this->product([], ['S' => ['Price' => 12], 'M' => ['Price' => 12]]);
        $type = AttributeType::find_or_make('Size');
        $type->Label = $label;
        $type->write();

        $this->assertStringContainsString('hidden>' . $message . '</p>', $this->body());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function languages(): array
    {
        return [
            'a word' => ['nl_NL', 'Maat', 'Kies een maat'],
            'an abbreviation' => ['nl_NL', 'USB-poort', 'Kies een USB-poort'],
            'a German noun' => ['de_DE', 'Größe', 'Bitte wählen: Größe'],
        ];
    }

    /**
     * @param array<string, mixed> $variation
     */
    private function isSoldOut(array $variation): bool
    {
        return $variation['soldOut'] ?? false;
    }

    /**
     * @return array<int, string> name and note of each button, without the currency sign
     */
    private function chips(string $body): array
    {
        preg_match_all(
            '#chip__name">([^<]+)</span>\s*(?:<span class="silvershop-ui-chip__note">[^\w<]*([^<]+)</span>)?#',
            $body,
            $matches,
            PREG_SET_ORDER
        );

        return array_map(static fn (array $chip): string => trim($chip[1] . ' ' . ($chip[2] ?? '')), $matches);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(string $body): array
    {
        $this->assertSame(1, preg_match('/data-silvershop-product-variations="([^"]+)"/', $body, $match));

        return json_decode(html_entity_decode($match[1], ENT_QUOTES), true, 512, JSON_THROW_ON_ERROR);
    }
}
