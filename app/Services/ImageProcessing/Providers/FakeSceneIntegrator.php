<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\Integration;

/**
 * Leaves the composed image as it is: the calculated shadow is the final one.
 */
class FakeSceneIntegrator implements SceneIntegrator
{
    public function integrate(string $image): Integration
    {
        return new Integration($image, null, 0);
    }
}
