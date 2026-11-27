<?php

namespace App\Services\ImageProcessing\Contracts;

use App\Services\ImageProcessing\Integration;

/**
 * Makes the vehicle sit naturally in the studio (shadow, reflection, light
 * around the edges). It receives the whole composed image, but the pipeline
 * pastes the original vehicle pixels back over whatever it returns.
 */
interface SceneIntegrator
{
    /**
     * @param  string  $image  JPEG binary of the vehicle already composed on the scene.
     */
    public function integrate(string $image): Integration;
}
