<?php

namespace Database\Factories;

use App\Models\CounselorAvailability;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CounselorAvailability>
 */
class CounselorAvailabilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'counselor_id' => User::factory(),
            'day_of_week' => fake()->numberBetween(1, 5),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'slot_duration_minutes' => 45,
            'is_active' => true,
        ];
    }

    /**
     * Attach availability to a specific guidance associate and their campus.
     */
    public function forCounselor(User $counselor): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $counselor->tenant_id,
            'counselor_id' => $counselor->getKey(),
        ]);
    }
}
