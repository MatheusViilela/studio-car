<?php

namespace Database\Factories;

use App\Models\Background;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Background>
 */
class BackgroundFactory extends Factory
{
    /**
     * Define the model's default state. Without a company the scene is global.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = Str::uuid();

        return [
            'company_id' => null,
            'name' => 'Estúdio '.fake()->word(),
            'image_path' => "backgrounds/global/{$uuid}.jpg",
            'thumbnail_path' => "backgrounds/global/{$uuid}-thumbnail.jpg",
            'floor_line' => 0.82,
            'position' => 0,
        ];
    }

    /**
     * Indicate that the scene belongs to a single company.
     */
    public function forCompany(?Company $company = null): static
    {
        return $this->state(fn () => [
            'company_id' => $company ?? Company::factory(),
        ]);
    }
}
