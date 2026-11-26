<?php

namespace App\Services\ImageProcessing;

use App\Exceptions\VehicleNotFoundInPhoto;
use App\Services\ImageProcessing\Contracts\Segmenter;
use Imagick;

/**
 * Turns a yard photo into a studio photo, always in this order:
 * 1. segmentation (the vehicle mask), 2. composition on the scene with the
 * original vehicle pixels on top. Shadows, the plate blur and the logo will
 * slot in between without ever touching the vehicle pixels.
 */
class ImagePipeline
{
    public function __construct(
        private Segmenter $segmenter,
        private StudioCompositor $compositor,
    ) {}

    /**
     * @param  string  $original  JPEG binary of the upright original.
     * @param  string|null  $mask  A mask from an earlier run of the same photo; reusing it saves a paid segmentation.
     * @param  string  $background  Scene image binary.
     * @param  float  $floorLine  Where the tires touch the scene floor, from 0 (top) to 1 (bottom).
     *
     * @throws VehicleNotFoundInPhoto
     */
    public function process(string $original, ?string $mask, string $background, float $floorLine): PipelineResult
    {
        $segmentation = $mask === null ? $this->segmenter->segment($original) : null;
        $mask ??= $segmentation?->mask;

        $result = $this->compositor->compose(
            $this->read($original),
            $this->read((string) $mask),
            $this->read($background),
            $floorLine,
        );

        $image = $result['image'];
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(90);
        $studio = $image->getImageBlob();

        $image->thumbnailImage(config('media.thumbnail_width'), 0);
        $image->setImageCompressionQuality(80);
        $thumbnail = $image->getImageBlob();
        $image->clear();

        return new PipelineResult(
            image: $studio,
            thumbnail: $thumbnail,
            mask: (string) $mask,
            transform: $result['transform'],
            provider: $segmentation?->provider,
            costCents: $segmentation->costCents ?? 0,
        );
    }

    private function read(string $binary): Imagick
    {
        $image = new Imagick;
        $image->readImageBlob($binary);

        return $image;
    }
}
