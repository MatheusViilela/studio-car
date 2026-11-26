<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\Segmenter;
use App\Services\ImageProcessing\Segmentation;
use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * Pretends the vehicle is an ellipse in the lower middle of the photo. Used in
 * tests and whenever no provider key is configured, so nothing spends credits.
 */
class FakeSegmenter implements Segmenter
{
    public function segment(string $image): Segmentation
    {
        $photo = new Imagick;
        $photo->pingImageBlob($image);
        $width = $photo->getImageWidth();
        $height = $photo->getImageHeight();

        $mask = new Imagick;
        $mask->newImage($width, $height, new ImagickPixel('black'));

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('white'));
        $draw->ellipse($width * 0.5, $height * 0.58, $width * 0.38, $height * 0.2, 0, 360);
        $mask->drawImage($draw);

        $mask->setImageType(Imagick::IMGTYPE_GRAYSCALE);
        $mask->setImageFormat('png');

        return new Segmentation($mask->getImageBlob(), 'fake', 0);
    }
}
