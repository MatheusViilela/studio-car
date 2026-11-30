<?php

namespace Database\Factories;

use App\Models\TrialInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TrialInvitation>
 */
class TrialInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token_hash' => TrialInvitation::hashToken(Str::random(40)),
            'note' => fake()->company(),
            'expires_at' => now()->addDays(7),
        ];
    }

    /**
     * The invitation for a known token, so tests can visit its link.
     */
    public function withToken(string $token): static
    {
        return $this->state(fn () => ['token_hash' => TrialInvitation::hashToken($token)]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subMinute()]);
    }

    public function used(): static
    {
        return $this->state(fn () => ['used_at' => now()]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => ['revoked_at' => now()]);
    }
}
