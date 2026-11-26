<?php

namespace App\Services\ImageProcessing;

use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * Draws a seamless photo studio (cyclorama): a wall that curves softly into
 * the floor, a light spot behind the car and a gentle vignette. No AI and no
 * external files, so the platform's scenes can be rebuilt at any time.
 */
class StudioBackdropRenderer
{
    /**
     * @param  string  $wallTop  Wall color at the top of the image.
     * @param  string  $horizon  Color where the wall meets the floor.
     * @param  string  $floor  Floor color at the bottom of the image.
     * @param  float  $horizonLine  Height of the wall/floor curve, from 0 (top) to 1 (bottom).
     * @param  float  $spotlight  Strength of the light spot behind the car, from 0 to 1.
     * @param  float  $vignette  Darkening of the corners, from 0 to 1.
     * @return string JPEG binary.
     */
    public function render(
        int $width,
        int $height,
        string $wallTop,
        string $horizon,
        string $floor,
        float $horizonLine = 0.6,
        float $spotlight = 0.35,
        float $vignette = 0.25,
    ): string {
        $image = $this->verticalProfile($width, $height, $wallTop, $horizon, $floor, $horizonLine);

        if ($spotlight > 0) {
            $this->glow($image, 'white', $spotlight, 0.5, $horizonLine - 0.08, 0.42, 0.34);
            $this->glow($image, 'white', $spotlight * 0.5, 0.5, $horizonLine + 0.25, 0.5, 0.12);
        }

        if ($vignette > 0) {
            $this->vignette($image, $vignette);
        }

        $this->grain($image);

        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(92);
        $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $image->setImageType(Imagick::IMGTYPE_TRUECOLOR);

        $binary = $image->getImageBlob();
        $image->clear();

        return $binary;
    }

    /**
     * The wall and floor gradients drawn on a 1px column, blurred so the curve
     * between them has no visible seam, then stretched to the full width.
     */
    private function verticalProfile(int $width, int $height, string $wallTop, string $horizon, string $floor, float $horizonLine): Imagick
    {
        $wallHeight = (int) round($height * $horizonLine);

        $profile = new Imagick;
        $profile->newImage(1, $height, new ImagickPixel($floor));

        $wall = new Imagick;
        $wall->newPseudoImage(1, $wallHeight, "gradient:{$wallTop}-{$horizon}");
        $profile->compositeImage($wall, Imagick::COMPOSITE_OVER, 0, 0);

        $floorGradient = new Imagick;
        $floorGradient->newPseudoImage(1, $height - $wallHeight, "gradient:{$horizon}-{$floor}");
        $profile->compositeImage($floorGradient, Imagick::COMPOSITE_OVER, 0, $wallHeight);

        $profile->blurImage(0, $height * 0.04);
        $profile->resizeImage($width, $height, Imagick::FILTER_POINT, 1);

        return $profile;
    }

    /**
     * A touch of grain that hides banding in the smooth gradients. The noise is
     * drawn on neutral gray, so the overlay blend leaves the tones intact.
     */
    private function grain(Imagick $image): void
    {
        $noise = new Imagick;
        $noise->newImage($image->getImageWidth(), $image->getImageHeight(), new ImagickPixel('gray50'));
        $noise->addNoiseImage(Imagick::NOISE_GAUSSIAN);

        // Squeeze the noise around 50% gray: x * 0.12 + 0.44 keeps the mean at 0.5.
        $quantum = Imagick::getQuantum();
        $noise->evaluateImage(Imagick::EVALUATE_MULTIPLY, 0.12);
        $noise->evaluateImage(Imagick::EVALUATE_ADD, $quantum * 0.44);

        $image->compositeImage($noise, Imagick::COMPOSITE_OVERLAY, 0, 0);
    }

    /**
     * A soft elliptical light. Positions and radii are fractions of the image size.
     */
    private function glow(Imagick $image, string $color, float $opacity, float $centerX, float $centerY, float $radiusX, float $radiusY): void
    {
        $layer = $this->blurredEllipse($image, $color, 'none', $centerX, $centerY, $radiusX, $radiusY);
        $layer->evaluateImage(Imagick::EVALUATE_MULTIPLY, $opacity, Imagick::CHANNEL_ALPHA);

        $image->compositeImage($layer, Imagick::COMPOSITE_OVER, 0, 0);
    }

    /**
     * Darkens the borders, leaving a large clear ellipse in the middle.
     */
    private function vignette(Imagick $image, float $strength): void
    {
        $hole = $this->blurredEllipse($image, 'white', 'none', 0.5, 0.55, 0.62, 0.6);

        $shade = new Imagick;
        $shade->newImage($image->getImageWidth(), $image->getImageHeight(), new ImagickPixel('black'));
        $shade->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        $shade->compositeImage($hole, Imagick::COMPOSITE_DSTOUT, 0, 0);
        $shade->evaluateImage(Imagick::EVALUATE_MULTIPLY, $strength, Imagick::CHANNEL_ALPHA);

        $image->compositeImage($shade, Imagick::COMPOSITE_OVER, 0, 0);
    }

    /**
     * An ellipse drawn on a small canvas and blurred, then scaled up: cheap and
     * free of the hard edges of ImageMagick's radial gradients.
     */
    private function blurredEllipse(Imagick $image, string $color, string $background, float $centerX, float $centerY, float $radiusX, float $radiusY): Imagick
    {
        $scale = 8;
        $width = (int) ceil($image->getImageWidth() / $scale);
        $height = (int) ceil($image->getImageHeight() / $scale);

        $layer = new Imagick;
        $layer->newImage($width, $height, new ImagickPixel($background));
        $layer->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel($color));
        $draw->ellipse($width * $centerX, $height * $centerY, $width * $radiusX * 0.7, $height * $radiusY * 0.7, 0, 360);
        $layer->drawImage($draw);

        $layer->blurImage(0, min($width * $radiusX, $height * $radiusY) * 0.45);
        $layer->resizeImage($image->getImageWidth(), $image->getImageHeight(), Imagick::FILTER_TRIANGLE, 1);

        return $layer;
    }
}
