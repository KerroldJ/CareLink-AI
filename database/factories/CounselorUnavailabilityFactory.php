<?php

namespace Database\Factories;

use App\Models\CounselorUnavailability;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CounselorUnavailability>
 */
class CounselorUnavailabilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(1, 10))->setTime(13, 0);

        return [
            'tenant_id' => Tenant::factory(),
            'counselor_id' => User::factory(),
            'starts_at' => $start,
            'ends_at' => (clone $start)->addHours(3),
            'reason' => 'Division Guidance Coordination Meeting',
        ];
    }

    /**
     * Attach unavailability to a specific guidance associate and their campus.
     */
    public function forCounselor(User $counselor): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $counselor->tenant_id,
            'counselor_id' => $counselor->getKey(),
        ]);
    }
}
