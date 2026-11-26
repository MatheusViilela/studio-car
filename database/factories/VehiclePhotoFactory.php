<?php

namespace Database\Factories;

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
}
