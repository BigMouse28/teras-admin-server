<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source_academic_year_id' => AcademicYear::factory(),
            'target_academic_year_id' => AcademicYear::factory(),
            'source_section_id' => null,
            'target_section_id' => null,
            'employee_id' => Employee::factory(),
            'status' => 'draft',
            'notes' => fake()->optional()->sentence(),
            'processed_at' => null,
        ];
    }
}
