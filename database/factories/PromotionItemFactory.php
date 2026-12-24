<?php

namespace Database\Factories;

use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromotionItem>
 */
class PromotionItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'promotion_id' => Promotion::factory(),
            'student_id' => Student::factory(),
            'source_student_section_id' => null,
            'target_section_id' => null,
            'action' => fake()->randomElement(['naik', 'tinggal kelas', 'lulus', 'mutasi keluar', 'mutasi masuk']),
            'status' => 'pending',
        ];
    }
}
