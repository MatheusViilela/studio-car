<?php

namespace App\Services\ImageProcessing\Contracts;

use App\Services\ImageProcessing\Segmentation;

/**
 * Finds the vehicle in a photo. Only a mask comes back: the vehicle pixels in
 * the final image always come from the original photo.
 */
interface Segmenter
{
    /**
     * @param  string  $image  JPEG binary of the upright original.
     */
    public function segment(string $image): Segmentation;
}
