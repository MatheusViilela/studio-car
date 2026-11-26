<?php

namespace App\Services\ImageProcessing;

use Imagick;

/**
 * Puts the dealership logo in the top right corner of the studio image, the
 * area the vehicle never reaches on a well framed photo.
 */
class LogoStamper
{
    /** Widest the logo may get, as a fraction of the image width. */
    private const MAX_WIDTH = 0.16;

    /** Tallest the logo may get, as a fraction of the image height. */
    private const MAX_HEIGHT = 0.1;

    /** Distance from the borders, as a fraction of the image width. */
    private const MARGIN = 0.03;

    /**
     * @param  string  $logo  PNG or WEBP binary, ideally with a transparent background.
     */
    public function stamp(Imagick $image, string $logo): void
    {
        $stamp = new Imagick;
        $stamp->readImageBlob($logo);
        $stamp->transformImageColorspace(Imagick::COLORSPACE_SRGB);

        $width = $image->getImageWidth();
        $height = $image->getImageHeight();
        $scale = min(
            $width * self::MAX_WIDTH / $stamp->getImageWidth(),
            $height * self::MAX_HEIGHT / $stamp->getImageHeight(),
        );

        $stamp->resizeImage(
            max(1, (int) round($stamp->getImageWidth() * $scale)),
            max(1, (int) round($stamp->getImageHeight() * $scale)),
            Imagick::FILTER_LANCZOS,
            1,
        );

        $margin = (int) round($width * self::MARGIN);
        $image->compositeImage($stamp, Imagick::COMPOSITE_OVER, $width - $stamp->getImageWidth() - $margin, $margin);

        $stamp->clear();
    }
}
