<?php

namespace Database\Factories;

use App\Enums\SchoolLevel;
use App\Models\GradeLevel;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeLevel>
 */
class GradeLevelFactory extends Factory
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
            'name' => 'Grade '.fake()->unique()->numberBetween(1, 999),
            'school_level' => SchoolLevel::JuniorHigh->value,
            'sort_order' => fake()->numberBetween(1, 12),
        ];
    }

    /**
     * Assign the grade level to a specific school campus tenant.
     */
    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $tenant->getKey(),
        ]);
    }
}
