<?php

namespace App\Services\ImageProcessing;

use App\Exceptions\VehicleNotFoundInPhoto;
use App\Services\ImageProcessing\Contracts\Segmenter;
use Imagick;

/**
 * Turns a yard photo into a studio photo, always in this order:
 * 1. segmentation (the vehicle mask);
 * 2. composition on the scene, scaled and standing on the floor line;
 * 3. shadow and reflection drawn on the floor around the vehicle;
 * 4. the original vehicle pixels pasted on top of everything;
 * 5. extras: the dealership logo (the plate blur will come here too).
 * Steps 2 to 4 happen in the StudioCompositor.
 */
class ImagePipeline
{
    public function __construct(
        private Segmenter $segmenter,
        private StudioCompositor $compositor,
        private LogoStamper $logoStamper,
    ) {}

    /**
     * @param  string  $original  JPEG binary of the upright original.
     * @param  string|null  $mask  A mask from an earlier run of the same photo; reusing it saves a paid segmentation.
     * @param  string  $background  Scene image binary.
     * @param  float  $floorLine  Where the tires touch the scene floor, from 0 (top) to 1 (bottom).
     * @param  string|null  $logo  The dealership logo binary, stamped on the result when given.
     *
     * @throws VehicleNotFoundInPhoto
     */
    public function process(string $original, ?string $mask, string $background, float $floorLine, ?string $logo = null): PipelineResult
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

        if ($logo !== null) {
            $this->logoStamper->stamp($image, $logo);
        }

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
