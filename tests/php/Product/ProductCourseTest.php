<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CardPart;
use SilverShop\StorefrontComponents\Tests\Card\Stub\StockStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\CourseDateStub;
use SilverShop\StorefrontComponents\Tests\Product\Stub\CourseStub;
use SilverStripe\Core\Config\Config;

/**
 * A course: its dates are choices like any other, and one that is full or has been can't be booked.
 */
class ProductCourseTest extends ProductTestCase
{
    protected static $required_extensions = [
        Product::class => [StockStub::class, CourseStub::class],
        Variation::class => [StockStub::class, CourseDateStub::class],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        CourseDateStub::$seats = [];
    }

    /**
     * Seats of its own, without a stock record: a full date stays on the page as sold out, so the customer can ask for
     * an email when there is a seat again.
     */
    public function testSeatsWithoutStock(): void
    {
        CourseDateStub::$seats = ['1' => 8, '2' => 0, '3' => 2];
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 3);
        $ids = $this->course(['1' => 65, '2' => 65, '3' => 45]);

        $body = $this->body();
        $this->assertSame(
            ['Day 1 · Delft 65.00', 'Day 2 · Delft Sold out', 'Day 3 · Delft 45.00'],
            $this->dates($body)
        );
        $this->assertStringContainsString('Only 2 places left', $body);
        $this->send(['SessionID' => $ids['2']]);
        $this->assertNull($this->cart());
        $this->assertStringContainsString('This choice is sold out', $this->body());

        CourseDateStub::$seats = ['1' => 0, '2' => 0, '3' => 0];
        $this->assertStringContainsString('-availability">Sold out</p>', $this->body());
    }

    public function testDates(): void
    {
        StockStub::$stock = ['1' => 8, '2' => 0, '3' => 2, 'past' => 5];
        Config::modify()->set(CardPart::class, 'low_stock_threshold', 3);
        $this->course(['1' => 65, '2' => 65, '3' => 45, 'past' => 65]);

        $body = $this->body();
        $this->assertStringContainsString('silvershop-product-choice--dates', $body);
        $this->assertMatchesRegularExpression('#<legend[^>]*>Choose a date<#', $body);
        $this->assertSame(
            ['Day 1 · Delft 65.00', 'Day 2 · Delft Sold out', 'Day 3 · Delft 45.00'],
            $this->dates($body)
        );
        // The module promises a list that may not be there.
        $this->assertStringNotContainsString('waitlist', $body);
        $this->assertSame(3, preg_match_all('/type="radio" name="SessionID"[^>]+ required>/', $body));
        $this->assertMatchesRegularExpression('#>From</span>\s*<span[^>]+>[^<]*45\.00#', $body);
        $this->assertStringContainsString('Only 2 places left', $body);
    }

    public function testBooksAndRefuses(): void
    {
        StockStub::$stock = ['1' => 1, '2' => 0, 'past' => 5];
        $ids = $this->course(['1' => 65, '2' => 65, 'past' => 65]);

        foreach (['2' => 'This choice is sold out', 'past' => 'Not an allowed value'] as $date => $message) {
            $this->send(['SessionID' => $ids[$date]]);
            $this->assertNull($this->cart(), (string) $date);
            $this->assertStringContainsString($message, $this->body());
        }
        $this->send();
        $this->assertNull($this->cart());
        $this->assertMatchesRegularExpression('#-error>Choose a date</p>#', $this->body());
        // Two people on the last seat.
        $this->send(['SessionID' => $ids['1'], 'Quantity' => 2]);
        $this->assertNull($this->cart());

        $this->send(['SessionID' => $ids['1']]);
        $this->assertSame($ids['1'], (int) $this->cart()->Items()->first()->ProductVariationID);
    }

    public function testFullCourse(): void
    {
        // A seat left on a date that has been doesn't count.
        StockStub::$stock = ['1' => 0, '2' => 0, 'past' => 5];
        $this->course(['1' => 65, '2' => 65, 'past' => 65]);

        $body = $this->body();
        $this->assertStringContainsString('<p class="silvershop-product-availability">Sold out</p>', $body);
        $this->assertStringNotContainsString('name="SessionID"', $body);
        $this->assertSame('sold-out', Product::get()->first()->SilverShopCard()->Badge->Type);
    }

    public function testNoDatesToCome(): void
    {
        $this->course(['past' => 65]);

        $body = $this->body();
        $this->assertStringContainsString('-availability">No dates planned at the moment</p>', $body);
        $this->assertStringNotContainsString('<form', $body);
    }

    /**
     * @param array<string|int, float> $dates price by SKU
     * @return array<string|int, int> ID by SKU
     */
    private function course(array $dates): array
    {
        $product = $this->product(['InternalItemID' => 'course']);
        $ids = [];
        foreach ($dates as $name => $price) {
            $date = Variation::create(['ProductID' => $product->ID, 'Price' => $price]);
            $date->InternalItemID = (string) $name;
            $date->write();
            $date->publishSingle();
            $ids[$name] = (int) $date->ID;
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function dates(string $body): array
    {
        preg_match_all('#<label class="silvershop-ui-chip.*?</label>#s', $body, $matches);

        return array_map(static fn (string $html): string => trim((string) preg_replace(
            ['/\p{Sc}/u', '/\s+/u'],
            ['', ' '],
            html_entity_decode(strip_tags($html))
        )), $matches[0]);
    }
}
