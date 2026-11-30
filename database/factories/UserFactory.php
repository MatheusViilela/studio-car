<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Give every created user the member role unless a state replaces it.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(UserRole::Member));
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'onboarded_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user owns the company.
     */
    /**
     * A user who has not seen the guided tour yet.
     */
    public function notOnboarded(): static
    {
        return $this->state(fn (array $attributes) => [
            'onboarded_at' => null,
        ]);
    }

    /**
     * A user who manages the platform: test invitations and so on.
     */
    public function platformAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_platform_admin' => true,
        ]);
    }

    public function owner(): static
    {
        return $this->afterCreating(fn (User $user) => $user->syncRoles(UserRole::Owner));
    }

    /**
     * Indicate that the user administers the company.
     */
    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->syncRoles(UserRole::Admin));
    }
}
