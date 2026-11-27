<?php

namespace App\Services\ImageProcessing;

use Imagick;

/**
 * The one change allowed on the vehicle: a studio grade applied the same way
 * to every pixel, like a photographer's color correction. It tones down the
 * sky and trees reflected on the paint, deepens the blacks and softens the
 * highlights, so a car shot outdoors sits better in the studio. It never
 * moves, redraws or retouches any part of the vehicle.
 */
class VehicleToneGrader
{
    /** Saturation kept, in percent: yard reflections are often blue or green. */
    private const SATURATION = 72;

    /** Strength of the gentle S-shaped contrast curve. */
    private const CONTRAST = 2.5;

    /** Middle of the contrast curve, as a fraction of the tonal range. */
    private const MIDPOINT = 0.45;

    /** Pure white is mapped to 1 / this, so harsh sun highlights do not clip. */
    private const HIGHLIGHT_ROLLOFF = 1.06;

    /**
     * Expects the photo before its transparency is set, so every channel is color.
     */
    public function grade(Imagick $image): void
    {
        $quantum = Imagick::getQuantum();

        $image->modulateImage(100, self::SATURATION, 100);
        $image->sigmoidalContrastImage(true, self::CONTRAST, self::MIDPOINT * $quantum);
        $image->levelImage(0, 1.0, $quantum * self::HIGHLIGHT_ROLLOFF);
    }
}
