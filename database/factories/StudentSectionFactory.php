<?php

namespace Database\Factories;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentSection>
 */
class StudentSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'section_id' => Section::factory(),
            'status' => fake()->randomElement(['aktif', 'lulus', 'tinggal kelas', 'mutasi keluar', 'mutasi masuk', 'drop out']),
        ];
    }
}
