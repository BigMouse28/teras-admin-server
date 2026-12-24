<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startYear = fake()->unique()->numberBetween(2020, 2040);

        return [
            'name' => "{$startYear}/".($startYear + 1),
            'date_start' => "{$startYear}-07-01",
            'date_end' => ($startYear + 1).'-06-30',
            'is_active' => false,
        ];
    }
}
