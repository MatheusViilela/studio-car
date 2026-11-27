<?php

namespace App\Services\ImageProcessing\Contracts;

use App\Enums\PhotoKind;
use App\Services\ImageProcessing\Integration;

/**
 * Generative pipeline: the AI receives the yard photo and the empty studio and
 * returns the finished studio photograph, perspective and lighting included.
 * Unlike the composite pipeline, the original pixels are not pasted back.
 */
interface StudioComposer
{
    /**
     * @param  string  $photo  JPEG binary of the upright yard photo.
     * @param  string  $scene  Image binary of the empty studio.
     */
    public function compose(string $photo, string $scene, PhotoKind $kind): Integration;
}
