<?php

namespace Database\Seeders;

use App\Models\DailyNote;
use App\Models\Employee;
use App\Models\Student;
use App\Models\StudentSection;
use Illuminate\Database\Seeder;
use RuntimeException;

class DailyNoteSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::query()->where('nis', 'like', 'DEMO-2026-%')->get();
        $studentSections = StudentSection::query()
            ->whereIn('student_id', $students->modelKeys())
            ->with('section')
            ->get()
            ->keyBy('student_id');
        $employees = Employee::query()->where('is_active', true)->get();
        $noteCount = max($students->count(), fake()->numberBetween(600, 1000));

        for ($number = 0; $number < $noteCount; $number++) {
            $student = $students->get($number) ?? $students->random();
            $studentSection = $studentSections->get($student->id);

            if ($studentSection === null) {
                throw new RuntimeException("No section enrollment found for student {$student->id}.");
            }

            DailyNote::factory()->create([
                'student_id' => $student->id,
                'section_id' => $studentSection->section_id,
                'employee_id' => $employees->random()->id,
                'academic_year_id' => $studentSection->section->academic_year_id,
                'date' => fake()->dateTimeBetween('-90 days', 'now')->format('Y-m-d'),
            ]);
        }
    }
}
