<?php

namespace Database\Factories;

use App\Enums\SchoolLevel;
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
            'school_id_code' => (string) fake()->unique()->numberBetween(304000, 309999),
            'slug' => Str::slug($campusName).'-'.fake()->unique()->numberBetween(100, 999),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'municipality' => fake()->randomElement([
                'Kabacan',
                'Midsayap',
                'M\'lang',
                'Carmen',
                'Makilala',
                'Tulunan',
                'Pigcawayan',
            ]),
            'district' => 'District '.fake()->numberBetween(1, 3),
            'school_level' => SchoolLevel::Integrated->value,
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
