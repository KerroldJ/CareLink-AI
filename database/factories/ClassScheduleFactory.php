<?php

namespace Database\Factories;

use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSchedule>
 */
class ClassScheduleFactory extends Factory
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
            'section_id' => Section::factory(),
            'day_of_week' => fake()->numberBetween(1, 5),
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'subject_name' => fake()->randomElement(['Mathematics', 'Science', 'English', 'Filipino', 'MAPEH', 'Homeroom Guidance']),
            'teacher_name' => fake()->name(),
            'is_core_subject' => true,
        ];
    }

    /**
     * Bind the schedule block to a specific section and its tenant.
     */
    public function forSection(Section $section): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => $section->tenant_id,
            'section_id' => $section->getKey(),
        ]);
    }
}
