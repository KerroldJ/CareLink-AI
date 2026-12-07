<?php

namespace Database\Factories;

use App\Models\LearnerProfile;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearnerProfile>
 */
class LearnerProfileFactory extends Factory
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
            'user_id' => User::factory(),
            'lrn' => fake()->unique()->numerify('12080#######'),
            'birthdate' => fake()->dateTimeBetween('-18 years', '-9 years')->format('Y-m-d'),
            'sex' => fake()->randomElement(['female', 'male']),
            'guardian_name' => fake()->name(),
            'guardian_relationship' => fake()->randomElement(['Mother', 'Father', 'Guardian', 'Aunt', 'Uncle']),
            'guardian_phone' => '+63 9'.fake()->numerify('## ### ####'),
            'home_address' => fake()->streetAddress().', Cotabato',
            'emergency_contact_notes' => null,
            'parental_consent_signed_at' => now(),
        ];
    }

    /**
     * Attach the profile to a specific learner account and its tenant.
     */
    public function forLearner(User $learner): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $learner->tenant_id,
            'user_id' => $learner->getKey(),
        ]);
    }
}
