<?php

namespace App\Services\ImageProcessing\Contracts;

use Imagick;

/**
 * Grounds the vehicle on the scene floor (contact shadow, reflection) by
 * drawing only on the scene, before the vehicle is pasted on top of it.
 */
interface ShadowGenerator
{
    /**
     * @param  Imagick  $scene  The scene, drawn on in place.
     * @param  Imagick  $vehicle  The vehicle cutout (transparent around it), already at its final size.
     * @param  int  $x  Where the cutout's left edge sits on the scene.
     * @param  int  $y  Where the cutout's top edge sits on the scene.
     */
    public function apply(Imagick $scene, Imagick $vehicle, int $x, int $y): void;
}
