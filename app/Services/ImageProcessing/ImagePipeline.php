<?php

namespace App\Services\ImageProcessing;

use App\Enums\PhotoKind;
use App\Exceptions\VehicleNotFoundInPhoto;
use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * Turns a yard photo into a studio photo, always in this order:
 * 1. segmentation (the vehicle mask);
 * 2. composition on the scene, scaled and standing on the floor line, with a
 *    calculated shadow (StudioCompositor);
 * 3. AI around the vehicle: shadow, reflection and light (SceneIntegrator),
 *    used only on the floor around the lower part of the vehicle;
 * 4. the original vehicle pixels pasted back on top of everything;
 * 5. extras: the dealership logo (the plate blur will come here too).
 *
 * When the AI step fails the whole photo fails, so the job can retry it.
 */
class ImagePipeline
{
    /**
     * Where the AI result starts to be used, as a fraction of the vehicle
     * height from its top. Above it the calculated composition is kept: the
     * AI sometimes redraws the vehicle slightly larger or higher, and its copy
     * would show around the original as a ghost roof or mirrors.
     */
    private const AI_FLOOR_FROM = 0.7;

    public function __construct(
        private Segmenter $segmenter,
        private StudioCompositor $compositor,
        private SceneIntegrator $integrator,
        private StudioComposer $composer,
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

        $composition = $this->compositor->compose(
            $this->read($original),
            $this->read((string) $mask),
            $this->read($background),
            $floorLine,
        );

        $vehicle = $composition['vehicle'];
        [$image, $integration] = $this->integrate(
            $composition['image'],
            floorFrom: (int) round($composition['vehicleY'] + $vehicle->getImageHeight() * self::AI_FLOOR_FROM),
            feather: max(1.0, $vehicle->getImageHeight() * 0.05),
        );

        // The vehicle always ends up with its original pixels, whatever the AI drew.
        $image->compositeImage($vehicle, Imagick::COMPOSITE_OVER, $composition['vehicleX'], $composition['vehicleY']);
        $vehicle->clear();

        if ($logo !== null) {
            $this->logoStamper->stamp($image, $logo);
        }

        [$studio, $thumbnail] = $this->encode($image);

        return new PipelineResult(
            image: $studio,
            thumbnail: $thumbnail,
            mask: (string) $mask,
            transform: $composition['transform'],
            provider: $segmentation?->provider,
            costCents: $segmentation->costCents ?? 0,
            integrationProvider: $integration?->provider,
            integrationCostCents: $integration->costCents ?? 0,
        );
    }

    /**
     * Generative pipeline: the AI receives the yard photo and the scene and
     * returns the finished photograph, which only gets the logo here. There is
     * no mask and no transform: the AI decides where the vehicle goes.
     *
     * @param  string  $original  JPEG binary of the upright original.
     * @param  string  $background  Scene image binary.
     * @param  string|null  $logo  The dealership logo binary, stamped on the result when given.
     */
    public function processGenerative(string $original, string $background, PhotoKind $kind, ?string $logo = null): PipelineResult
    {
        $composition = $this->composer->compose($original, $background, $kind);

        $image = $this->read($composition->image);
        $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $image->setImageType(Imagick::IMGTYPE_TRUECOLOR);

        if ($logo !== null) {
            $this->logoStamper->stamp($image, $logo);
        }

        [$studio, $thumbnail] = $this->encode($image);

        return new PipelineResult(
            image: $studio,
            thumbnail: $thumbnail,
            mask: null,
            transform: null,
            provider: null,
            costCents: 0,
            integrationProvider: $composition->provider,
            integrationCostCents: $composition->costCents,
        );
    }

    /**
     * An interior shot: the cabin stays exactly where it is and the studio
     * shows through the glass, slightly out of focus like a view from inside.
     * The segmentation separates the cabin from what is seen through the
     * windows; the AI integration is not used. The transform maps the
     * original onto the result, for the slider.
     *
     * @param  string  $original  JPEG binary of the upright original.
     * @param  string|null  $mask  A mask from an earlier run of the same photo; reusing it saves a paid segmentation.
     * @param  string  $background  Scene image binary.
     * @param  string|null  $logo  The dealership logo binary, stamped on the result when given.
     */
    public function processInterior(string $original, ?string $mask, string $background, ?string $logo = null): PipelineResult
    {
        $segmentation = $mask === null ? $this->segmenter->segment($original) : null;
        $mask ??= $segmentation?->mask;

        $cabin = $this->read($original);
        $originalWidth = $cabin->getImageWidth();
        $cabin->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $cabin->setImageType(Imagick::IMGTYPE_TRUECOLOR);

        // Never enlarged: only big phone photos are brought down to the studio size.
        $maxWidth = config('media.studio_width');
        $maxHeight = config('media.studio_height');
        if ($cabin->getImageWidth() > $maxWidth || $cabin->getImageHeight() > $maxHeight) {
            $cabin->resizeImage($maxWidth, $maxHeight, Imagick::FILTER_LANCZOS, 1, true);
        }

        $width = $cabin->getImageWidth();
        $height = $cabin->getImageHeight();

        // The same uniform light and color improvement on every cabin pixel.
        $pixels = $width * $height;
        $cabin->contrastStretchImage($pixels * 0.005, $pixels * 0.995);
        $cabin->unsharpMaskImage(0, 1, 0.4, 0.02);

        $cabinMask = $this->read((string) $mask);
        $cabinMask->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
        $cabinMask->transformImageColorspace(Imagick::COLORSPACE_GRAY);
        $cabinMask->resizeImage($width, $height, Imagick::FILTER_TRIANGLE, 1);

        $cabin->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        $cabin->compositeImage($cabinMask, Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        $image = $this->throughTheGlass($this->read($background), $width, $height);
        $image->compositeImage($cabin, Imagick::COMPOSITE_OVER, 0, 0);
        $cabin->clear();
        $cabinMask->clear();

        if ($logo !== null) {
            $this->logoStamper->stamp($image, $logo);
        }

        $transform = [
            'scale' => round($width / $originalWidth, 6),
            'x' => 0,
            'y' => 0,
            'width' => $width,
            'height' => $height,
        ];

        [$studio, $thumbnail] = $this->encode($image);

        return new PipelineResult(
            image: $studio,
            thumbnail: $thumbnail,
            mask: (string) $mask,
            transform: $transform,
            provider: $segmentation?->provider,
            costCents: $segmentation->costCents ?? 0,
        );
    }

    /**
     * The scene as seen from inside the car: covering the whole photo,
     * centered, and softly out of focus.
     */
    private function throughTheGlass(Imagick $scene, int $width, int $height): Imagick
    {
        $scene->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $scene->setImageType(Imagick::IMGTYPE_TRUECOLOR);

        $scale = max($width / $scene->getImageWidth(), $height / $scene->getImageHeight());
        $scene->resizeImage(
            (int) ceil($scene->getImageWidth() * $scale),
            (int) ceil($scene->getImageHeight() * $scale),
            Imagick::FILTER_LANCZOS,
            1,
        );
        $scene->cropImage(
            $width,
            $height,
            intdiv($scene->getImageWidth() - $width, 2),
            intdiv($scene->getImageHeight() - $height, 2),
        );
        $scene->setImagePage(0, 0, 0, 0);
        $scene->blurImage(0, max(1, $width / 250));

        return $scene;
    }

    /**
     * The final JPEG and its thumbnail. The image is cleared afterwards.
     *
     * @return array{0: string, 1: string}
     */
    private function encode(Imagick $image): array
    {
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(90);
        $studio = $image->getImageBlob();

        $image->thumbnailImage(config('media.thumbnail_width'), 0);
        $image->setImageCompressionQuality(80);
        $thumbnail = $image->getImageBlob();
        $image->clear();

        return [$studio, $thumbnail];
    }

    /**
     * The composed image with the AI result blended in on the floor around the
     * vehicle, or the composed image itself when no AI is configured.
     *
     * @param  int  $floorFrom  Scene row where the AI result starts to show.
     * @param  float  $feather  Height of the soft transition into the AI result.
     * @return array{0: Imagick, 1: Integration|null}
     */
    private function integrate(Imagick $composed, int $floorFrom, float $feather): array
    {
        $composed->setImageFormat('jpeg');
        $composed->setImageCompressionQuality(90);

        $integration = $this->integrator->integrate($composed->getImageBlob());

        if ($integration->provider === null) {
            return [$composed, null];
        }

        $width = $composed->getImageWidth();
        $height = $composed->getImageHeight();

        $result = $this->read($integration->image);
        $result->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
        $result->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $result->setImageType(Imagick::IMGTYPE_TRUECOLOR);

        $floor = new Imagick;
        $floor->newImage($width, $height, new ImagickPixel('black'));
        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('white'));
        $draw->rectangle(0, $floorFrom, $width, $height);
        $floor->drawImage($draw);
        $floor->blurImage(0, $feather);
        $floor->setImageAlphaChannel(Imagick::ALPHACHANNEL_OFF);

        $result->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        $result->compositeImage($floor, Imagick::COMPOSITE_COPYOPACITY, 0, 0);
        $composed->compositeImage($result, Imagick::COMPOSITE_OVER, 0, 0);

        $result->clear();
        $floor->clear();

        return [$composed, $integration];
    }

    private function read(string $binary): Imagick
    {
        $image = new Imagick;
        $image->readImageBlob($binary);

        return $image;
    }
}
