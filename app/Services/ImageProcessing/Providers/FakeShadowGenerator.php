<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\ShadowGenerator;
use Imagick;

/**
 * Leaves the scene untouched, for tests that check exact scene pixels.
 */
class FakeShadowGenerator implements ShadowGenerator
{
    public function apply(Imagick $scene, Imagick $vehicle, int $x, int $y): void {}
}
