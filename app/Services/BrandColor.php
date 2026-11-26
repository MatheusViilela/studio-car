<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * A company's brand color and the readable variants the interface needs.
 *
 * Flux uses three accent variables per theme: the button background (accent),
 * text drawn in the accent color (accent-content) and text on top of the
 * accent (accent-foreground). Only the brand color is chosen; the variants are
 * derived so text keeps WCAG AA contrast in light and dark mode.
 */
final class BrandColor
{
    /** Page background in light mode. */
    public const LIGHT_BACKGROUND = '#ffffff';

    /** Page background in dark mode (zinc-800 in this project's palette). */
    public const DARK_BACKGROUND = '#262626';

    private const TEXT_CONTRAST = 4.5;

    private const DARK_BUTTON_CONTRAST = 2.0;

    /** Below this contrast against white, buttons disappear into the page. */
    private const MIN_LIGHT_BUTTON_CONTRAST = 1.25;

    private function __construct(public readonly string $hex) {}

    public static function fromHex(string $hex): self
    {
        if (! self::isValidHex($hex)) {
            throw new InvalidArgumentException("Invalid hex color [{$hex}].");
        }

        return new self(strtolower($hex));
    }

    public static function isValidHex(string $hex): bool
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1;
    }

    /**
     * Whether primary buttons stay visible on the white page.
     */
    public function isVisibleOnLightBackground(): bool
    {
        return self::contrast($this->hex, self::LIGHT_BACKGROUND) >= self::MIN_LIGHT_BUTTON_CONTRAST;
    }

    /**
     * CSS variables for light mode.
     *
     * @return array{accent: string, content: string, foreground: string}
     */
    public function lightVariables(): array
    {
        return [
            'accent' => $this->hex,
            'content' => self::adjustUntilContrast($this->hex, self::LIGHT_BACKGROUND, self::TEXT_CONTRAST, lighten: false),
            'foreground' => self::readableTextOn($this->hex),
        ];
    }

    /**
     * CSS variables for dark mode.
     *
     * @return array{accent: string, content: string, foreground: string}
     */
    public function darkVariables(): array
    {
        $accent = self::adjustUntilContrast($this->hex, self::DARK_BACKGROUND, self::DARK_BUTTON_CONTRAST, lighten: true);

        return [
            'accent' => $accent,
            'content' => self::adjustUntilContrast($this->hex, self::DARK_BACKGROUND, self::TEXT_CONTRAST, lighten: true),
            'foreground' => self::readableTextOn($accent),
        ];
    }

    /**
     * WCAG contrast ratio between two hex colors, from 1 to 21.
     */
    public static function contrast(string $first, string $second): float
    {
        $lighter = max(self::luminance($first), self::luminance($second));
        $darker = min(self::luminance($first), self::luminance($second));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private static function readableTextOn(string $background): string
    {
        return self::contrast($background, '#ffffff') >= self::contrast($background, '#171717')
            ? '#ffffff'
            : '#171717';
    }

    /**
     * Darken or lighten the color, keeping its hue, until it reaches the contrast.
     */
    private static function adjustUntilContrast(string $hex, string $background, float $target, bool $lighten): string
    {
        [$hue, $saturation, $lightness] = self::toHsl(self::toRgb($hex));
        $candidate = $hex;

        while (self::contrast($candidate, $background) < $target) {
            $lightness = $lighten ? $lightness + 0.02 : $lightness - 0.02;

            if ($lightness <= 0 || $lightness >= 1) {
                return $lighten ? '#ffffff' : '#000000';
            }

            $candidate = self::toHex(self::fromHsl($hue, $saturation, $lightness));
        }

        return $candidate;
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::toRgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function toRgb(string $hex): array
    {
        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private static function toHex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     * @return array{0: float, 1: float, 2: float}
     */
    private static function toHsl(array $rgb): array
    {
        [$red, $green, $blue] = array_map(fn (int $channel): float => $channel / 255, $rgb);

        $max = max($red, $green, $blue);
        $min = min($red, $green, $blue);
        $lightness = ($max + $min) / 2;

        if ($max === $min) {
            return [0.0, 0.0, $lightness];
        }

        $delta = $max - $min;
        $saturation = $lightness > 0.5 ? $delta / (2 - $max - $min) : $delta / ($max + $min);

        $hue = match ($max) {
            $red => ($green - $blue) / $delta + ($green < $blue ? 6 : 0),
            $green => ($blue - $red) / $delta + 2,
            default => ($red - $green) / $delta + 4,
        };

        return [$hue / 6, $saturation, $lightness];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function fromHsl(float $hue, float $saturation, float $lightness): array
    {
        if ($saturation == 0.0) {
            $gray = (int) round($lightness * 255);

            return [$gray, $gray, $gray];
        }

        $q = $lightness < 0.5 ? $lightness * (1 + $saturation) : $lightness + $saturation - $lightness * $saturation;
        $p = 2 * $lightness - $q;

        return [
            (int) round(self::hueToChannel($p, $q, $hue + 1 / 3) * 255),
            (int) round(self::hueToChannel($p, $q, $hue) * 255),
            (int) round(self::hueToChannel($p, $q, $hue - 1 / 3) * 255),
        ];
    }

    private static function hueToChannel(float $p, float $q, float $t): float
    {
        $t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);

        return match (true) {
            $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
            $t < 1 / 2 => $q,
            $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
            default => $p,
        };
    }
}
