<?php

namespace App\Services\ImageProcessing;

final readonly class PipelineResult
{
    /**
     * @param  string  $image  Studio JPEG binary.
     * @param  string  $thumbnail  Small JPEG binary of the studio image.
     * @param  string|null  $mask  Grayscale PNG binary used to cut the vehicle, or the cabin of an interior shot; null in the generative pipeline.
     * @param  array{scale: float, x: int, y: int, width: int, height: int}|null  $transform  How the original was placed on the scene; null when the AI placed it.
     * @param  string|null  $provider  Who segmented the vehicle; null when an earlier mask was reused.
     * @param  int  $costCents  Cost of the segmentation.
     * @param  string|null  $integrationProvider  Who integrated the vehicle into the scene; null when the calculated shadow was kept.
     */
    public function __construct(
        public string $image,
        public string $thumbnail,
        public ?string $mask,
        public ?array $transform,
        public ?string $provider,
        public int $costCents,
        public ?string $integrationProvider = null,
        public int $integrationCostCents = 0,
    ) {}
}
