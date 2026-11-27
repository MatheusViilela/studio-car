<?php

namespace App\Services\ImageProcessing;

use App\Exceptions\VehicleNotFoundInPhoto;
use App\Services\ImageProcessing\Contracts\ShadowGenerator;
use Imagick;
use ImagickPixel;

/**
 * Places the vehicle on the scene: scales it to a consistent size, stands its
 * tires on the scene's floor line, lets the shadow generator draw on the floor
 * and pastes the original pixels through the mask as the last layer. The only
 * change to the vehicle is the uniform studio grade; nothing here invents or
 * repaints vehicle pixels.
 */
class StudioCompositor
{
    public function __construct(
        private ShadowGenerator $shadows,
        private VehicleToneGrader $grader,
    ) {}

    /** Widest the vehicle may get, as a fraction of the scene width. */
    private const MAX_WIDTH = 0.86;

    /** Tallest the vehicle may get, as a fraction of the scene height. */
    private const MAX_HEIGHT = 0.62;

    /** The vehicle is never enlarged more than this, to keep it sharp. */
    private const MAX_SCALE = 1.5;

    /** A mask covering less than this share of the photo means no vehicle was found. */
    private const MIN_COVERAGE = 0.02;

    /** How close to the bottom of the photo (as a fraction) counts as cut by it. */
    private const EDGE_TOLERANCE = 0.01;

    /**
     * The vehicle cutout and where it sits are returned too, so later steps
     * can paste the original pixels back on top.
     *
     * @param  float  $floorLine  Where the tires touch the scene floor, from 0 (top) to 1 (bottom).
     * @return array{image: Imagick, transform: array{scale: float, x: int, y: int, width: int, height: int}, vehicle: Imagick, vehicleX: int, vehicleY: int}
     *
     * @throws VehicleNotFoundInPhoto
     */
    public function compose(Imagick $original, Imagick $mask, Imagick $background, float $floorLine): array
    {
        $photoWidth = $original->getImageWidth();
        $photoHeight = $original->getImageHeight();

        $mask = $this->normalizeMask($mask, $photoWidth, $photoHeight);
        $box = $this->boundingBox($mask);

        $sceneWidth = $background->getImageWidth();
        $sceneHeight = $background->getImageHeight();

        $scale = min(
            $sceneWidth * self::MAX_WIDTH / $box['width'],
            $sceneHeight * self::MAX_HEIGHT / $box['height'],
            self::MAX_SCALE,
        );

        $x = ($sceneWidth - $box['width'] * $scale) / 2 - $box['x'] * $scale;
        $y = $sceneHeight * $floorLine - ($box['y'] + $box['height']) * $scale;

        // A vehicle cut at the bottom of the photo has no tires to stand on the
        // floor line, so its cut edge goes down to the bottom of the scene.
        if ($photoHeight * (1 - self::EDGE_TOLERANCE) <= $box['y'] + $box['height']) {
            $y = $sceneHeight - ($box['y'] + $box['height']) * $scale;
        }

        $transform = [
            'scale' => round($scale, 6),
            'x' => (int) round($x),
            'y' => (int) round($y),
            'width' => $sceneWidth,
            'height' => $sceneHeight,
        ];

        $cutout = $this->cutout($original, $mask);
        $cutout->resizeImage(
            max(1, (int) round($photoWidth * $scale)),
            max(1, (int) round($photoHeight * $scale)),
            Imagick::FILTER_LANCZOS,
            1,
        );

        // Only the vehicle itself, so the shadows know where its outline ends.
        $left = (int) floor($box['x'] * $scale);
        $top = (int) floor($box['y'] * $scale);
        $cutout->cropImage(
            max(1, min($cutout->getImageWidth() - $left, (int) ceil($box['width'] * $scale) + 1)),
            max(1, min($cutout->getImageHeight() - $top, (int) ceil($box['height'] * $scale) + 1)),
            $left,
            $top,
        );
        $cutout->setImagePage(0, 0, 0, 0);

        // Grayscale scenes would turn the vehicle gray too.
        $image = clone $background;
        $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $image->setImageType(Imagick::IMGTYPE_TRUECOLOR);

        $this->shadows->apply($image, $cutout, $transform['x'] + $left, $transform['y'] + $top);

        // The original vehicle pixels always go on top of everything else.
        $image->compositeImage($cutout, Imagick::COMPOSITE_OVER, $transform['x'] + $left, $transform['y'] + $top);

        $mask->clear();

        return [
            'image' => $image,
            'transform' => $transform,
            'vehicle' => $cutout,
            'vehicleX' => $transform['x'] + $left,
            'vehicleY' => $transform['y'] + $top,
        ];
    }

    /**
     * A single-channel mask at the size of the photo.
     */
    private function normalizeMask(Imagick $mask, int $width, int $height): Imagick
    {
        $mask = clone $mask;
        $mask->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
        $mask->transformImageColorspace(Imagick::COLORSPACE_GRAY);

        if ($mask->getImageWidth() !== $width || $mask->getImageHeight() !== $height) {
            $mask->resizeImage($width, $height, Imagick::FILTER_TRIANGLE, 1);
        }

        return $mask;
    }

    /**
     * @return array{x: int, y: int, width: int, height: int}
     *
     * @throws VehicleNotFoundInPhoto
     */
    private function boundingBox(Imagick $mask): array
    {
        $coverage = $mask->getImageChannelMean(Imagick::CHANNEL_GRAY)['mean'] / Imagick::getQuantum();

        if ($coverage < self::MIN_COVERAGE) {
            throw new VehicleNotFoundInPhoto;
        }

        $trimmed = clone $mask;
        $trimmed->setImageBackgroundColor(new ImagickPixel('black'));
        $trimmed->borderImage(new ImagickPixel('black'), 1, 1);
        $trimmed->trimImage(Imagick::getQuantum() * 0.1);
        $page = $trimmed->getImagePage();

        $box = [
            'x' => max(0, $page['x'] - 1),
            'y' => max(0, $page['y'] - 1),
            'width' => $trimmed->getImageWidth(),
            'height' => $trimmed->getImageHeight(),
        ];

        $trimmed->clear();

        return $box;
    }

    /**
     * The original photo, studio graded, with everything outside the vehicle
     * made transparent.
     */
    private function cutout(Imagick $original, Imagick $mask): Imagick
    {
        $cutout = clone $original;
        $this->grader->grade($cutout);
        $cutout->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        $cutout->compositeImage($mask, Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        return $cutout;
    }
}
