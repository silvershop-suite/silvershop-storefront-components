<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

/**
 * Makes one colour of the shop readable everywhere in the email: as a button, as a link and in dark mode.
 */
final class EmailColour
{
    private const LIGHT = '#ffffff';

    private const DARK = '#1c1c1c';

    private function __construct(public readonly string $hex)
    {
    }

    /**
     * "#8a1538" or "#a13"; anything else gives the second colour.
     */
    public static function of(string $colour, string $default = '#222222'): self
    {
        $hex = strtolower(ltrim(trim($colour), '#'));
        if (preg_match('/^[0-9a-f]{3}$/', $hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return new self(preg_match('/^[0-9a-f]{6}$/', $hex) ? '#' . $hex : $default);
    }

    /**
     * Text on this colour: white, or nearly black on a light one.
     */
    public function ink(): string
    {
        return $this->contrast(self::LIGHT) >= 4.5 || $this->contrast(self::LIGHT) >= $this->contrast(self::DARK)
            ? self::LIGHT
            : self::DARK;
    }

    /**
     * The same colour, darker or lighter until it has this contrast with the background.
     */
    public function on(string $background, float $contrast): self
    {
        [$hue, $saturation, $lightness] = $this->hsl();
        $isDarker = self::of($background)->luminance() > 0.5;
        $step = $isDarker ? -0.02 : 0.02;
        // A light version of a strong colour is glaring on a dark background.
        $saturation *= $isDarker ? 1 : 0.75;
        $colour = $this;
        while ($colour->contrast($background) < $contrast && ($isDarker ? $lightness > 0 : $lightness < 1)) {
            $lightness = max(0, min(1, $lightness + $step));
            $colour = self::fromHsl($hue, $saturation, $lightness);
        }

        return $colour;
    }

    /**
     * As the guidelines for accessibility (WCAG) count it: 1 to 21.
     */
    public function contrast(string $other): float
    {
        $light = max($this->luminance(), self::of($other)->luminance());
        $dark = min($this->luminance(), self::of($other)->luminance());

        return ($light + 0.05) / ($dark + 0.05);
    }

    private function luminance(): float
    {
        [$red, $green, $blue] = array_map(
            static fn (float $part): float => $part <= 0.04045 ? $part / 12.92 : (($part + 0.055) / 1.055) ** 2.4,
            $this->rgb()
        );

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /**
     * @return array{float, float, float} each 0 to 1
     */
    private function rgb(): array
    {
        [$red, $green, $blue] = array_map(
            static fn (string $part): float => hexdec($part) / 255,
            str_split(substr($this->hex, 1), 2)
        );

        return [$red, $green, $blue];
    }

    /**
     * @return array{float, float, float} hue 0 to 6, the others 0 to 1
     */
    private function hsl(): array
    {
        [$red, $green, $blue] = $this->rgb();
        $max = max($red, $green, $blue);
        $min = min($red, $green, $blue);
        $range = $max - $min;
        $lightness = ($max + $min) / 2;
        if ($range <= 0) {
            return [0.0, 0.0, $lightness];
        }
        $hue = match ($max) {
            $red => fmod(($green - $blue) / $range + 6, 6),
            $green => ($blue - $red) / $range + 2,
            default => ($red - $green) / $range + 4,
        };

        return [$hue, $range / (1 - abs(2 * $lightness - 1)), $lightness];
    }

    private static function fromHsl(float $hue, float $saturation, float $lightness): self
    {
        $range = (1 - abs(2 * $lightness - 1)) * $saturation;
        $second = $range * (1 - abs(fmod($hue, 2) - 1));
        $parts = match ((int) $hue) {
            0 => [$range, $second, 0],
            1 => [$second, $range, 0],
            2 => [0, $range, $second],
            3 => [0, $second, $range],
            4 => [$second, 0, $range],
            default => [$range, 0, $second],
        };
        $hex = '#';
        foreach ($parts as $part) {
            $hex .= sprintf('%02x', (int) round(255 * ($part + $lightness - $range / 2)));
        }

        return new self($hex);
    }
}
