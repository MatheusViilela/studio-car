<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Segmentation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Imagick;
use ImagickKernel;

/**
 * Photoroom's background remover, asked for the alpha mask only.
 */
class PhotoroomSegmenter implements Segmenter
{
    private const URL = 'https://sdk.photoroom.com/v1/segment';

    public function __construct(
        private string $apiKey,
        private string $size,
        private int $costCents,
    ) {}

    public function segment(string $image): Segmentation
    {
        $mask = Http::withHeaders(['x-api-key' => $this->apiKey])
            ->timeout(60)
            ->attach('image_file', $image, 'photo.jpg', ['Content-Type' => 'image/jpeg'])
            ->post(self::URL, [
                'channels' => 'alpha',
                'size' => $this->size,
            ])
            ->throw()
            ->body();

        if ($this->isSandbox()) {
            $mask = $this->removeWatermark($mask);
        }

        return new Segmentation($mask, 'photoroom', $this->isSandbox() ? 0 : $this->costCents);
    }

    private function isSandbox(): bool
    {
        return Str::startsWith($this->apiKey, 'sandbox_');
    }

    /**
     * Sandbox masks carry a "Photoroom" watermark at about 30% gray, both over
     * the background and over the vehicle. A 50% threshold drops it from the
     * background and leaves letter-shaped holes in the vehicle, which a
     * morphological close fills. Edges get harder, which is fine for testing.
     */
    private function removeWatermark(string $mask): string
    {
        $image = new Imagick;
        $image->readImageBlob($mask);

        // Morphology is slow on full-size masks, so it runs on a reduced copy.
        $width = $image->getImageWidth();
        $height = $image->getImageHeight();
        $image->scaleImage(min($width, 1000), 0);

        $image->thresholdImage(Imagick::getQuantum() * 0.5);
        $radius = max(4, (int) round($image->getImageWidth() / 100));
        $image->morphology(Imagick::MORPHOLOGY_CLOSE, 1, ImagickKernel::fromBuiltIn(Imagick::KERNEL_DISK, (string) $radius));

        $image->resizeImage($width, $height, Imagick::FILTER_TRIANGLE, 1);

        $binary = $image->getImageBlob();
        $image->clear();

        return $binary;
    }
}
