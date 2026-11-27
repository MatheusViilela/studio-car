<?php

namespace Database\Factories;

use App\Enums\PhotoKind;
use App\Enums\PhotoStatus;
use App\Models\Vehicle;
use App\Models\VehiclePhoto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VehiclePhoto>
 */
class VehiclePhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'company_id' => fn (array $attributes) => Vehicle::withoutGlobalScopes()->whereKey($attributes['vehicle_id'])->value('company_id'),
            'source_path' => 'photos/source/'.Str::uuid().'.jpg',
            'position' => 0,
        ];
    }

    /**
     * Indicate that the original and thumbnail were generated.
     */
    public function prepared(): static
    {
        return $this->state(fn () => [
            'original_path' => 'photos/original/'.Str::uuid().'.jpg',
            'thumbnail_path' => 'photos/thumbnail/'.Str::uuid().'.jpg',
            'width' => 1600,
            'height' => 1200,
        ]);
    }

    /**
     * Indicate that the photo went through the studio: 1600x1200 original
     * shrunk to half and placed at (600, 400) on a 2400x1800 scene.
     */
    public function processed(): static
    {
        return $this->prepared()->state(fn () => [
            'status' => PhotoStatus::Done,
            'mask_path' => 'photos/mask/'.Str::uuid().'.png',
            'processed_path' => 'photos/processed/'.Str::uuid().'.jpg',
            'processed_thumbnail_path' => 'photos/processed-thumbnail/'.Str::uuid().'.jpg',
            'transform' => ['scale' => 0.5, 'x' => 600, 'y' => 400, 'width' => 2400, 'height' => 1800],
            'provider' => 'fake',
            'cost_cents' => 0,
            'processed_at' => now(),
        ]);
    }

    /**
     * Indicate that the photo shows the inside of the vehicle.
     */
    public function interior(): static
    {
        return $this->state(fn () => ['kind' => PhotoKind::Interior]);
    }
}
