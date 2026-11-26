<?php

namespace App\Services\ImageProcessing;

/**
 * A vehicle mask and what it cost to get it.
 */
final readonly class Segmentation
{
    /**
     * @param  string  $mask  Grayscale PNG binary: white is the vehicle, black the rest. May be smaller than the photo.
     */
    public function __construct(
        public string $mask,
        public string $provider,
        public int $costCents,
    ) {}
}
