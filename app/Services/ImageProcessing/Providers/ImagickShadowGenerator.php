<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\ShadowGenerator;
use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * Calculated floor effects, no AI: the floor under the body darkened where the
 * vehicle blocks the overhead light, a soft pool of shade around it, a darker
 * contact line that follows the real bottom outline of the vehicle (wheels at
 * different heights included) and a mirrored reflection.
 */
class ImagickShadowGenerator implements ShadowGenerator
{
    /** Opacity of the floor under the body, between the wheels. */
    private const UNDERBODY_OPACITY = 0.62;

    /** Opacity of the soft shade around the whole vehicle. */
    private const POOL_OPACITY = 0.4;

    /** Opacity of the contact shadow along the bottom outline. */
    private const CONTACT_OPACITY = 0.75;

    /** Opacity of the reflection right below the tires. */
    private const REFLECTION_OPACITY = 0.2;

    /** How far down the reflection reaches, as a fraction of the vehicle height. */
    private const REFLECTION_LENGTH = 0.16;

    /** Columns sampled to find the bottom outline of the vehicle. */
    private const OUTLINE_COLUMNS = 240;

    public function apply(Imagick $scene, Imagick $vehicle, int $x, int $y): void
    {
        $bottom = $y + $vehicle->getImageHeight();

        $alpha = clone $vehicle;
        $alpha->setImageAlphaChannel(Imagick::ALPHACHANNEL_EXTRACT);

        $this->reflection($scene, $vehicle, $alpha, $x, $bottom);
        $this->pool($scene, $alpha, $x, $bottom);
        $this->underbody($scene, $alpha, $x, $y);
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
        $bandHeight = max(1, (int) round($height * 0.1));
        $padding = (int) round($width * 0.08);

        $band = clone $alpha;
        $band->scaleImage($width, $bandHeight);

        $opacity = new Imagick;
        $opacity->newImage($width + 2 * $padding, $bandHeight + 2 * $padding, new ImagickPixel('black'));
        $opacity->compositeImage($band, Imagick::COMPOSITE_OVER, $padding, $padding);
        $opacity->blurImage(0, $width * 0.03);
        $opacity->evaluateImage(Imagick::EVALUATE_MULTIPLY, self::POOL_OPACITY);

        $shade = $this->shade($opacity);
        $scene->compositeImage($shade, Imagick::COMPOSITE_OVER, $x - $padding, $bottom - (int) round($bandHeight * 0.5) - $padding);

        $band->clear();
        $opacity->clear();
        $shade->clear();
    }

    /**
     * The floor between the bottom outline of the vehicle and the ground line,
     * like under the sills and bumpers, where the overhead light cannot reach.
     */
    private function underbody(Imagick $scene, Imagick $alpha, int $x, int $y): void
    {
        $width = $alpha->getImageWidth();
        $height = $alpha->getImageHeight();
        $padding = (int) round($width * 0.06);
        $outline = $this->bottomOutline($alpha);

        if (count($outline) < 2) {
            return;
        }

        $ground = $padding + $height + $height * 0.015;
        $points = array_map(fn (array $point): array => ['x' => $point['x'] + $padding, 'y' => $point['y'] + $padding], $outline);
        $points[] = ['x' => end($outline)['x'] + $padding, 'y' => $ground];
        $points[] = ['x' => $outline[0]['x'] + $padding, 'y' => $ground];

        $opacity = new Imagick;
        $opacity->newImage($width + 2 * $padding, $height + 2 * $padding, new ImagickPixel('black'));
        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('white'));
        $draw->polygon($points);
        $opacity->drawImage($draw);
        $opacity->blurImage(0, $width * 0.01);

        // Only near the ground: a vehicle cut by the photo border would
        // otherwise drop a tall block of shade from its cut side.
        $nearGround = $this->belowLevel($width + 2 * $padding, $height + 2 * $padding, $padding + $height * 0.84, $height * 0.05);
        $opacity->compositeImage($nearGround, Imagick::COMPOSITE_MULTIPLY, 0, 0);
        $opacity->evaluateImage(Imagick::EVALUATE_MULTIPLY, self::UNDERBODY_OPACITY);

        $shade = $this->shade($opacity);
        $scene->compositeImage($shade, Imagick::COMPOSITE_OVER, $x - $padding, $y - $padding);

        $opacity->clear();
        $nearGround->clear();
        $shade->clear();
    }

    /**
     * The lowest point of the vehicle in each sampled column, left to right.
     *
     * @return list<array{x: float, y: float}>
     */
    private function bottomOutline(Imagick $alpha): array
    {
        $width = $alpha->getImageWidth();
        $height = $alpha->getImageHeight();
        $columns = min(self::OUTLINE_COLUMNS, $width);
        $rows = max(1, intdiv($height, 2));

        $sample = clone $alpha;
        $sample->scaleImage($columns, $rows);
        $pixels = $sample->exportImagePixels(0, 0, $columns, $rows, 'I', Imagick::PIXEL_CHAR);
        $sample->clear();

        $outline = [];

        for ($column = 0; $column < $columns; $column++) {
            for ($row = $rows - 1; $row >= 0; $row--) {
                if ($pixels[$row * $columns + $column] > 127) {
                    $outline[] = [
                        'x' => ($column + 0.5) * $width / $columns,
                        'y' => ($row + 1) * $height / $rows,
                    ];

                    break;
                }
            }
        }

        return $outline;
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

        $floorOnly = $this->belowLevel($width + 2 * $padding, $height + 2 * $padding, $padding + $height * 0.8, $height * 0.04);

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
     * A grayscale layer: black above the level, white below, with a soft step.
     */
    private function belowLevel(int $width, int $height, float $level, float $softness): Imagick
    {
        $layer = new Imagick;
        $layer->newImage($width, $height, new ImagickPixel('black'));

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('white'));
        $draw->rectangle(0, $level, $width, $height);
        $layer->drawImage($draw);
        $layer->blurImage(0, $softness);
        $layer->setImageAlphaChannel(Imagick::ALPHACHANNEL_OFF);

        return $layer;
    }

    /**
     * A black layer whose opacity is the given grayscale image.
     */
    private function shade(Imagick $opacity): Imagick
    {
        $shade = new Imagick;
        $shade->newImage($opacity->getImageWidth(), $opacity->getImageHeight(), new ImagickPixel('black'));
        $shade->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);

        // Drawing turns the alpha channel on, and COPYOPACITY would copy it
        // instead of the gray levels that hold the shadow.
        $opacity->setImageAlphaChannel(Imagick::ALPHACHANNEL_OFF);
        $shade->compositeImage($opacity, Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        return $shade;
    }
}
