<?php

namespace Database\Seeders;

use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\StudentSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use RuntimeException;

class PromotionItemSeeder extends Seeder
{
    public function run(): void
    {
        $promotions = Promotion::query()->get()->keyBy('source_section_id');
        $studentSections = StudentSection::query()
            ->whereHas('student', fn (Builder $query) => $query->where('nis', 'like', 'DEMO-2026-%'))
            ->with('section')
            ->get();

        foreach ($studentSections as $studentSection) {
            $promotion = $promotions->get($studentSection->section_id);

            if ($promotion === null) {
                throw new RuntimeException("No promotion found for section {$studentSection->section_id}.");
            }

            PromotionItem::factory()->create([
                'promotion_id' => $promotion->id,
                'student_id' => $studentSection->student_id,
                'source_student_section_id' => $studentSection->id,
                'target_section_id' => $promotion->target_section_id,
                'action' => $studentSection->section->grade === 6 ? 'lulus' : 'naik',
                'status' => 'pending',
            ]);
        }
    }
}
