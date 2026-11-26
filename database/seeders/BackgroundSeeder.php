<?php

namespace Database\Seeders;

use App\Services\BackgroundService;
use App\Services\ImageProcessing\StudioBackdropRenderer;
use Illuminate\Database\Seeder;

/**
 * The platform's studio scenes. Safe to run again: scenes are matched by name
 * and their images redrawn. Run in production with
 * `php artisan db:seed --class=BackgroundSeeder`.
 */
class BackgroundSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, wall_top: string, horizon: string, floor: string, spotlight: float, vignette: float}>
     */
    private const SCENES = [
        ['name' => 'Estúdio branco', 'wall_top' => '#e6e6e6', 'horizon' => '#f7f7f7', 'floor' => '#d4d4d4', 'spotlight' => 0.6, 'vignette' => 0.15],
        ['name' => 'Estúdio cinza', 'wall_top' => '#6b6b6b', 'horizon' => '#a3a3a3', 'floor' => '#767676', 'spotlight' => 0.35, 'vignette' => 0.3],
        ['name' => 'Estúdio escuro', 'wall_top' => '#0e0e0e', 'horizon' => '#2c2c2c', 'floor' => '#151515', 'spotlight' => 0.18, 'vignette' => 0.45],
    ];

    /** Where the wall curves into the floor. */
    private const HORIZON_LINE = 0.6;

    /** Where the tires touch the floor. */
    private const FLOOR_LINE = 0.84;

    public function run(StudioBackdropRenderer $renderer, BackgroundService $backgroundService): void
    {
        foreach (self::SCENES as $position => $scene) {
            $image = $renderer->render(
                width: config('media.studio_width'),
                height: config('media.studio_height'),
                wallTop: $scene['wall_top'],
                horizon: $scene['horizon'],
                floor: $scene['floor'],
                horizonLine: self::HORIZON_LINE,
                spotlight: $scene['spotlight'],
                vignette: $scene['vignette'],
            );

            $backgroundService->storeGlobal($scene['name'], $image, self::FLOOR_LINE, $position);
        }
    }
}
