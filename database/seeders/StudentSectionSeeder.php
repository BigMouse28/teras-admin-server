<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSection;
use Illuminate\Database\Seeder;

class StudentSectionSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $sections = Section::query()
            ->where('academic_year_id', $academicYear->id)
            ->get();

        Student::query()->where('nis', 'like', 'DEMO-2026-%')->each(
            fn (Student $student) => StudentSection::factory()
                ->for($student)
                ->for($sections->random())
                ->create(['status' => 'aktif']),
        );
    }
}
