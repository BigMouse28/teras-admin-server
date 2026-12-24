<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Section;
use Illuminate\Database\Seeder;

class SectionSeeder extends Seeder
{
    public function run(): void
    {
        $employees = Employee::query()->where('is_active', true)->get();
        $currentYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $nextYear = AcademicYear::query()->where('name', '2027/2028')->firstOrFail();
        $classNames = ['Al Fajr', 'Ad Dhuha', 'Al Asr'];

        foreach ([$currentYear, $nextYear] as $academicYear) {
            foreach (range(1, 6) as $grade) {
                foreach ($classNames as $className) {
                    Section::factory()->create([
                        'academic_year_id' => $academicYear->id,
                        'grade' => $grade,
                        'name' => $className,
                        'wali_kelas_id' => $employees->random()->id,
                    ]);
                }
            }
        }
    }
}
