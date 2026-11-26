<?php

use App\Exceptions\VehicleNotFoundInPhoto;
use App\Services\ImageProcessing\StudioCompositor;

/**
 * A black mask with a white rectangle where the "vehicle" is.
 */
function rectangleMask(int $width, int $height, int $left, int $top, int $right, int $bottom): Imagick
{
    $mask = new Imagick;
    $mask->newImage($width, $height, new ImagickPixel('black'));

    $draw = new ImagickDraw;
    $draw->setFillColor(new ImagickPixel('white'));
    $draw->rectangle($left, $top, $right, $bottom);
    $mask->drawImage($draw);

    return $mask;
}

function readImage(string $binary): Imagick
{
    $image = new Imagick;
    $image->readImageBlob($binary);

    return $image;
}

/**
 * @return array{0: int, 1: int, 2: int}
 */
function rgbAt(Imagick $image, int $x, int $y): array
{
    $color = $image->getImagePixelColor($x, $y)->getColor();

    return [$color['r'], $color['g'], $color['b']];
}

test('the vehicle pixels come from the original and the rest from the scene', function () {
    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300, 'rgb(200,30,40)', 'png')),
        rectangleMask(400, 300, 100, 100, 299, 199),
        readImage(solidImage(240, 180, 'rgb(120,120,120)')),
        floorLine: 0.84,
    );

    expect(rgbAt($result['image'], 120, 120))->toBe([200, 30, 40])
        ->and(rgbAt($result['image'], 5, 5))->toBe([120, 120, 120]);
});

test('the vehicle is centered with its tires on the scene floor line', function () {
    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300)),
        rectangleMask(400, 300, 100, 100, 299, 199),
        readImage(solidImage(240, 180, 'gray')),
        floorLine: 0.84,
    );

    ['scale' => $scale, 'x' => $x, 'y' => $y] = $result['transform'];

    expect($y + 200 * $scale)->toEqualWithDelta(180 * 0.84, 1)
        ->and($x + 100 * $scale + 200 * $scale / 2)->toEqualWithDelta(120, 1);
});

test('a vehicle cut by the left border of the photo stays against the left border of the scene', function () {
    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300)),
        rectangleMask(400, 300, 0, 100, 199, 199),
        readImage(solidImage(240, 180, 'gray')),
        floorLine: 0.84,
    );

    expect($result['transform']['x'])->toBe(0);
});

test('a photo where no vehicle was found is refused', function () {
    app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300)),
        rectangleMask(400, 300, 0, 0, 5, 5),
        readImage(solidImage(240, 180, 'gray')),
        floorLine: 0.84,
    );
})->throws(VehicleNotFoundInPhoto::class);

test('the vehicle keeps its colors on a grayscale scene', function () {
    $scene = readImage(solidImage(240, 180, 'gray'));
    $scene->transformImageColorspace(Imagick::COLORSPACE_GRAY);

    $result = app(StudioCompositor::class)->compose(
        readImage(solidImage(400, 300, 'rgb(200,30,40)', 'png')),
        rectangleMask(400, 300, 100, 100, 299, 199),
        $scene,
        floorLine: 0.84,
    );

    expect(rgbAt($result['image'], 120, 120))->toBe([200, 30, 40]);
});
