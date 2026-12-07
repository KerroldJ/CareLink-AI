<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $campusName = fake()->unique()->city().' High School Campus';

        return [
            'name' => $campusName,
            'code' => strtoupper(fake()->unique()->bothify('CL-###??')),
            'slug' => Str::slug($campusName).'-'.fake()->unique()->numberBetween(100, 999),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'contact_email' => fake()->unique()->companyEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'is_active' => true,
        ];
    }

    /**
     * Mark the school campus as inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
