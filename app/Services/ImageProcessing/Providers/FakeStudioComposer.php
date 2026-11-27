<?php

namespace App\Services\ImageProcessing\Providers;

use App\Enums\PhotoKind;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use App\Services\ImageProcessing\Integration;

/**
 * Returns the yard photo untouched, so the generative pipeline runs locally
 * and in tests without spending credit.
 */
class FakeStudioComposer implements StudioComposer
{
    public function compose(string $photo, string $scene, PhotoKind $kind): Integration
    {
        return new Integration($photo, 'fake', 0);
    }
}
