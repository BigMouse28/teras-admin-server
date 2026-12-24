<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Promotion;
use App\Models\Section;
use Illuminate\Database\Seeder;
use RuntimeException;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $sourceAcademicYear = AcademicYear::query()->where('name', '2026/2027')->firstOrFail();
        $targetAcademicYear = AcademicYear::query()->where('name', '2027/2028')->firstOrFail();
        $sourceSections = Section::query()
            ->where('academic_year_id', $sourceAcademicYear->id)
            ->get();
        $targetSections = Section::query()
            ->where('academic_year_id', $targetAcademicYear->id)
            ->get()
            ->keyBy(fn (Section $section): string => $section->grade.'|'.$section->name);
        $employees = Employee::query()->where('is_active', true)->get();

        foreach ($sourceSections as $sourceSection) {
            $targetSection = $sourceSection->grade < 6
                ? $targetSections->get(($sourceSection->grade + 1).'|'.$sourceSection->name)
                : null;

            if ($sourceSection->grade < 6 && $targetSection === null) {
                throw new RuntimeException("No next-grade section found for section {$sourceSection->id}.");
            }

            Promotion::factory()->create([
                'source_academic_year_id' => $sourceAcademicYear->id,
                'target_academic_year_id' => $targetAcademicYear->id,
                'source_section_id' => $sourceSection->id,
                'target_section_id' => $targetSection?->id,
                'employee_id' => $employees->random()->id,
                'status' => 'draft',
                'notes' => "Promotion from grade {$sourceSection->grade} {$sourceSection->name}.",
            ]);
        }
    }
}
