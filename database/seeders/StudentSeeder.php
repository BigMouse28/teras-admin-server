<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $studentCount = fake()->numberBetween(600, 1000);

        foreach (range(1, $studentCount) as $number) {
            Student::factory()->create([
                'nis' => sprintf('DEMO-2026-%04d', $number),
                'nisn' => sprintf('999999%04d', $number),
            ]);
        }
    }
}
