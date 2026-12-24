<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Section;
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
            'academic_year_id' => AcademicYear::factory(),
            'grade' => fake()->numberBetween(1, 6),
            'name' => fake()->unique()->word(),
            'wali_kelas_id' => Employee::factory(),
        ];
    }
}
