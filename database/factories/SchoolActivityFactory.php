<?php

namespace Database\Factories;

use App\Enums\SchoolActivityType;
use App\Models\SchoolActivity;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolActivity>
 */
class SchoolActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(1, 14))->setTime(8, 0);

        return [
            'tenant_id' => Tenant::factory(),
            'grade_level_id' => null,
            'section_id' => null,
            'title' => fake()->randomElement(['Quarterly Examination', 'Flag Ceremony & Assembly', 'Campus Foundation Day']),
            'activity_type' => fake()->randomElement(SchoolActivityType::values()),
            'description' => fake()->sentence(),
            'starts_at' => $start,
            'ends_at' => (clone $start)->addHours(4),
            'blocks_counseling' => true,
        ];
    }

    /**
     * Assign the activity to a specific school campus.
     */
    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $tenant->getKey(),
        ]);
    }
}
