<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Laravel\Cashier\Subscription;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
        ];
    }

    /**
     * A company invited to the test environment, with its test photos.
     */
    public function onTrial(int $photos = 3): static
    {
        return $this->state(fn () => ['trial_photos' => $photos]);
    }

    /**
     * A company with an active subscription to the given plan of config/plans.php.
     */
    public function subscribed(string $plan = 'essencial'): static
    {
        return $this->afterCreating(function (Company $company) use ($plan): void {
            $priceId = config("plans.plans.{$plan}.price_id") ?? "price_{$plan}";
            config(["plans.plans.{$plan}.price_id" => $priceId]);

            Subscription::factory()->for($company, 'owner')->withPrice($priceId)->create();
        });
    }
}
