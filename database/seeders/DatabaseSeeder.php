<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AcademicYearSeeder::class,
            EmployeeSeeder::class,
            SectionSeeder::class,
            StudentSeeder::class,
            StudentSectionSeeder::class,
            SchoolBellSeeder::class,
            DailyNoteSeeder::class,
            PromotionSeeder::class,
            PromotionItemSeeder::class,
        ]);
    }
}
