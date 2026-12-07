<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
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
            'grade_level_id' => GradeLevel::factory(),
            'name' => ucfirst(fake()->unique()->word()),
        ];
    }

    /**
     * Assign the section to a specific grade level and its school campus tenant.
     */
    public function forGradeLevel(GradeLevel $gradeLevel): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $gradeLevel->tenant_id,
            'grade_level_id' => $gradeLevel->getKey(),
        ]);
    }
}
