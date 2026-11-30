<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\PhotoProcessing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PhotoProcessing>
 */
class PhotoProcessingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
        ];
    }
}
