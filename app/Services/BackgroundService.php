<?php

namespace App\Services;

use App\Models\Background;
use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class BackgroundService
{
    /**
     * Create or replace a platform scene, offered to every company.
     *
     * @param  string  $image  JPEG binary at the studio size.
     */
    public function storeGlobal(string $name, string $image, float $floorLine, int $position): Background
    {
        $disk = Storage::disk(config('media.disk'));
        $basename = 'backgrounds/global/'.Str::slug($name);

        $thumbnail = ImageManager::usingDriver(Driver::class)
            ->decodeBinary($image)
            ->scaleDown(width: config('media.background_thumbnail_width'))
            ->encodeUsingFormat(Format::JPEG, quality: 82)
            ->toString();

        $disk->put("{$basename}.jpg", $image);
        $disk->put("{$basename}-thumbnail.jpg", $thumbnail);

        $background = Background::withoutGlobalScopes()
            ->whereNull('company_id')
            ->where('name', $name)
            ->firstOrNew();

        $background->fill([
            'name' => $name,
            'image_path' => "{$basename}.jpg",
            'thumbnail_path' => "{$basename}-thumbnail.jpg",
            'floor_line' => $floorLine,
            'position' => $position,
        ])->save();

        return $background;
    }

    /**
     * The company's chosen scene, or the first one available when it has none.
     */
    public function defaultFor(Company $company): ?Background
    {
        $chosen = $company->default_background_id === null
            ? null
            : Background::availableTo($company)->find($company->default_background_id);

        return $chosen ?? Background::availableTo($company)->first();
    }
}
