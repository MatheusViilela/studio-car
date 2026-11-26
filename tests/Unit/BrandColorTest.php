<?php

use App\Services\BrandColor;

test('text on the brand color is white for dark colors and dark for light colors', function (string $hex, string $foreground) {
    expect(BrandColor::fromHex($hex)->lightVariables()['foreground'])->toBe($foreground);
})->with([
    'navy' => ['#1e3a8a', '#ffffff'],
    'red' => ['#b91c1c', '#ffffff'],
    'yellow' => ['#fde047', '#171717'],
]);

test('accent text stays readable on the light page', function (string $hex) {
    $content = BrandColor::fromHex($hex)->lightVariables()['content'];

    expect(BrandColor::contrast($content, BrandColor::LIGHT_BACKGROUND))->toBeGreaterThanOrEqual(4.5);
})->with(['#fde047', '#22c55e', '#1e3a8a']);

test('accent text stays readable on the dark page', function (string $hex) {
    $content = BrandColor::fromHex($hex)->darkVariables()['content'];

    expect(BrandColor::contrast($content, BrandColor::DARK_BACKGROUND))->toBeGreaterThanOrEqual(4.5);
})->with(['#1e3a8a', '#000000', '#b91c1c']);

test('a black brand color is lightened for buttons in dark mode', function () {
    $accent = BrandColor::fromHex('#000000')->darkVariables()['accent'];

    expect(BrandColor::contrast($accent, BrandColor::DARK_BACKGROUND))->toBeGreaterThanOrEqual(2.0);
});

test('a color already readable is kept as is', function () {
    expect(BrandColor::fromHex('#1e3a8a')->lightVariables()['content'])->toBe('#1e3a8a');
});

test('near-white colors are not visible as buttons on the light page', function () {
    expect(BrandColor::fromHex('#fafafa')->isVisibleOnLightBackground())->toBeFalse()
        ->and(BrandColor::fromHex('#1e40af')->isVisibleOnLightBackground())->toBeTrue();
});

test('invalid hex colors are rejected', function () {
    BrandColor::fromHex('blue');
})->throws(InvalidArgumentException::class);
