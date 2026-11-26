<?php

namespace App\Services\ImageProcessing;

final readonly class PipelineResult
{
    /**
     * @param  string  $image  Studio JPEG binary.
     * @param  string  $thumbnail  Small JPEG binary of the studio image.
     * @param  string  $mask  Grayscale PNG binary used to cut the vehicle.
     * @param  array{scale: float, x: int, y: int, width: int, height: int}  $transform  How the original was placed on the scene.
     * @param  string|null  $provider  Who segmented the vehicle; null when an earlier mask was reused.
     */
    public function __construct(
        public string $image,
        public string $thumbnail,
        public string $mask,
        public array $transform,
        public ?string $provider,
        public int $costCents,
    ) {}
}
