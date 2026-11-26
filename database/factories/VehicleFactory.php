<?php

namespace Database\Factories;

use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2012, 2025);

        return [
            'company_id' => Company::factory(),
            'status' => VehicleStatus::Draft,
            'plate' => strtoupper(fake()->bothify('???#?##')),
            'brand' => fake()->randomElement(['Volkswagen', 'Chevrolet', 'Fiat', 'Toyota', 'Hyundai', 'Honda']),
            'model' => fake()->randomElement(['Polo', 'Onix', 'Argo', 'Corolla', 'HB20', 'Civic']),
            'version' => null,
            'manufacture_year' => $year,
            'model_year' => $year + 1,
            'color' => fake()->randomElement(['Branco', 'Prata', 'Preto', 'Cinza', 'Vermelho']),
            'mileage' => fake()->numberBetween(0, 150_000),
            'transmission' => fake()->randomElement(Transmission::cases()),
            'fuel' => Fuel::Flex,
            'doors' => 4,
            'price_cents' => fake()->numberBetween(40_000, 250_000) * 100,
            'fipe_code' => null,
            'notes' => null,
        ];
    }
}
