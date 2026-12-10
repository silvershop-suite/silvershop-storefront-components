<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\StorefrontComponents\Email\EmailColour;
use SilverShop\StorefrontComponents\Email\EmailPart;
use SilverShop\StorefrontComponents\Email\EmailStyles;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;

/**
 * Whatever colour a shop has, the button and the links can be read.
 */
class EmailColourTest extends SapphireTest
{
    protected $usesDatabase = false;

    #[DataProvider('provideColours')]
    public function testEveryColourCanBeRead(string $colour): void
    {
        Config::modify()->set(EmailPart::class, 'colour', $colour);
        $contrast = static fn (string $one, string $other): float => EmailColour::of(
            str_starts_with($one, '#') ? $one : EmailStyles::colour($one)
        )->contrast(str_starts_with($other, '#') ? $other : EmailStyles::colour($other));

        if ($colour !== '#e91e63') {
            $this->assertSame($colour, EmailStyles::colour('button'), "the shop's own");
        }
        $this->assertGreaterThanOrEqual(4.5, $contrast('button', 'button-ink'));
        $this->assertGreaterThanOrEqual(4.5, $contrast('link', '#ffffff'));
        $this->assertGreaterThanOrEqual(4.5, $contrast('link', '#f4f4f4'));
        $this->assertGreaterThanOrEqual(4.5, $contrast('dark-button', 'dark-button-ink'));
        $this->assertGreaterThanOrEqual(4.5, $contrast('dark-link', '#1c1c1e'));
        $this->assertGreaterThanOrEqual(4.5, $contrast('dark-link', '#28282b'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function provideColours(): array
    {
        $colours = [
            '#222222', '#1f5f4a', '#000000', '#ffffff', '#ffd400',
            '#d0021b', '#0b57d0', '#8a8a8a', '#e91e63', '#4caf50',
        ];

        return array_combine($colours, array_map(static fn (string $colour): array => [$colour], $colours));
    }

    public function testWhatIsAColour(): void
    {
        $this->assertSame('#aa1133', EmailColour::of('#a13')->hex);
        $this->assertSame('#8a1538', EmailColour::of(' 8A1538 ')->hex);
        $this->assertSame('#222222', EmailColour::of('red')->hex);
        $this->assertSame('#222222', EmailColour::of('')->hex);
        $this->assertEqualsWithDelta(21, EmailColour::of('#000')->contrast('#fff'), 0.01);
        $this->assertSame('#1f5f4a', EmailColour::of('#1f5f4a')->on('#ffffff', 4.5)->hex, 'already readable');
    }
}
