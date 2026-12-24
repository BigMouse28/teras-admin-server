<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        AcademicYear::query()->firstOrCreate(
            ['name' => '2026/2027'],
            [
                'date_start' => '2026-07-01',
                'date_end' => '2027-06-30',
                'is_active' => true,
            ],
        );

        AcademicYear::query()->firstOrCreate(
            ['name' => '2027/2028'],
            [
                'date_start' => '2027-07-01',
                'date_end' => '2028-06-30',
                'is_active' => false,
            ],
        );
    }
}
