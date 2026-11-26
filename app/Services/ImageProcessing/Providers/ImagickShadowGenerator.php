<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\ShadowGenerator;
use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * Calculated floor effects, no AI: a soft pool of shade under the body, a
 * darker contact line that follows the real bottom outline of the vehicle
 * (wheels at different heights included) and a faint mirrored reflection.
 */
class ImagickShadowGenerator implements ShadowGenerator
{
    /** Opacity of the soft shade under the whole vehicle. */
    private const POOL_OPACITY = 0.45;

    /** Opacity of the contact shadow along the bottom outline. */
    private const CONTACT_OPACITY = 0.6;

    /** Opacity of the reflection right below the tires. */
    private const REFLECTION_OPACITY = 0.1;

    /** How far down the reflection reaches, as a fraction of the vehicle height. */
    private const REFLECTION_LENGTH = 0.18;

    public function apply(Imagick $scene, Imagick $vehicle, int $x, int $y): void
    {
        $bottom = $y + $vehicle->getImageHeight();

        $alpha = clone $vehicle;
        $alpha->setImageAlphaChannel(Imagick::ALPHACHANNEL_EXTRACT);

        $this->reflection($scene, $vehicle, $alpha, $x, $bottom);
        $this->pool($scene, $alpha, $x, $bottom);
        $this->contact($scene, $alpha, $x, $y);

        $alpha->clear();
    }

    /**
     * The vehicle flipped upside down below itself, fading out quickly.
     */
    private function reflection(Imagick $scene, Imagick $vehicle, Imagick $alpha, int $x, int $bottom): void
    {
        $width = $vehicle->getImageWidth();
        $height = $vehicle->getImageHeight();
        $length = max(1, (int) round($height * self::REFLECTION_LENGTH));

        $fade = new Imagick;
        $fade->newPseudoImage(1, $length, 'gradient:white-black');
        $fade->evaluateImage(Imagick::EVALUATE_MULTIPLY, self::REFLECTION_OPACITY);
        $fade->setImageBackgroundColor(new ImagickPixel('black'));
        $fade->extentImage(1, $height, 0, 0);
        $fade->scaleImage($width, $height);

        $opacity = clone $alpha;
        $opacity->flipImage();
        $opacity->compositeImage($fade, Imagick::COMPOSITE_MULTIPLY, 0, 0);

        $reflection = clone $vehicle;
        $reflection->flipImage();
        $reflection->compositeImage($opacity, Imagick::COMPOSITE_COPYOPACITY, 0, 0);
        $reflection->blurImage(0, max(1, $height / 300));

        $scene->compositeImage($reflection, Imagick::COMPOSITE_OVER, $x, $bottom);

        $fade->clear();
        $opacity->clear();
        $reflection->clear();
    }

    /**
     * The silhouette squashed into a thin band at floor level and blurred wide.
     */
    private function pool(Imagick $scene, Imagick $alpha, int $x, int $bottom): void
    {
        $width = $alpha->getImageWidth();
        $height = $alpha->getImageHeight();
        $bandHeight = max(1, (int) round($height * 0.08));
        $padding = (int) round($width * 0.08);

        $band = clone $alpha;
        $band->scaleImage($width, $bandHeight);

        $opacity = new Imagick;
        $opacity->newImage($width + 2 * $padding, $bandHeight + 2 * $padding, new ImagickPixel('black'));
        $opacity->compositeImage($band, Imagick::COMPOSITE_OVER, $padding, $padding);
        $opacity->blurImage(0, $width * 0.025);
        $opacity->evaluateImage(Imagick::EVALUATE_MULTIPLY, self::POOL_OPACITY);

        $shade = $this->shade($opacity);
        $scene->compositeImage($shade, Imagick::COMPOSITE_OVER, $x - $padding, $bottom - (int) round($bandHeight * 0.75) - $padding);

        $band->clear();
        $opacity->clear();
        $shade->clear();
    }

    /**
     * The silhouette nudged down: only the strip under the bottom outline shows
     * around the vehicle. It is faded out above the lower part of the vehicle
     * so mirrors and bumpers do not cast shadows on the wall.
     */
    private function contact(Imagick $scene, Imagick $alpha, int $x, int $y): void
    {
        $width = $alpha->getImageWidth();
        $height = $alpha->getImageHeight();
        $offset = max(1, (int) round($height * 0.012));
        $padding = $offset * 4;

        $opacity = new Imagick;
        $opacity->newImage($width + 2 * $padding, $height + 2 * $padding, new ImagickPixel('black'));
        $opacity->compositeImage($alpha, Imagick::COMPOSITE_OVER, $padding, $padding + $offset);

        $floorOnly = new Imagick;
        $floorOnly->newImage($width + 2 * $padding, $height + 2 * $padding, new ImagickPixel('black'));
        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('white'));
        $draw->rectangle(0, $padding + $height * 0.8, $width + 2 * $padding, $height + 2 * $padding);
        $floorOnly->drawImage($draw);
        $floorOnly->blurImage(0, $height * 0.04);

        $opacity->compositeImage($floorOnly, Imagick::COMPOSITE_MULTIPLY, 0, 0);
        $opacity->blurImage(0, $offset);
        $opacity->evaluateImage(Imagick::EVALUATE_MULTIPLY, self::CONTACT_OPACITY);

        $shade = $this->shade($opacity);
        $scene->compositeImage($shade, Imagick::COMPOSITE_OVER, $x - $padding, $y - $padding);

        $opacity->clear();
        $floorOnly->clear();
        $shade->clear();
    }

    /**
     * A black layer whose opacity is the given grayscale image.
     */
    private function shade(Imagick $opacity): Imagick
    {
        $shade = new Imagick;
        $shade->newImage($opacity->getImageWidth(), $opacity->getImageHeight(), new ImagickPixel('black'));
        $shade->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        $shade->compositeImage($opacity, Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        return $shade;
    }
}
