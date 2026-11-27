<?php

namespace App\Services\ImageProcessing;

final readonly class Integration
{
    /**
     * @param  string  $image  Image binary, at any size with the same aspect ratio as the input.
     * @param  string|null  $provider  Who integrated the scene; null when the image was left as it was.
     */
    public function __construct(
        public string $image,
        public ?string $provider,
        public int $costCents,
    ) {}
}
