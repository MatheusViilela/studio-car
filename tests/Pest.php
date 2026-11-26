<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * A real image binary of a single color, for tests that run the image pipeline.
 */
function solidImage(int $width, int $height, string $color = 'red', string $format = 'jpeg'): string
{
    $image = new Imagick;
    $image->newImage($width, $height, new ImagickPixel($color));
    $image->setImageFormat($format);

    return $image->getImageBlob();
}
