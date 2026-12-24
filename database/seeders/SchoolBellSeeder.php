<?php

namespace Database\Seeders;

use App\Models\SchoolBell;
use Illuminate\Database\Seeder;

class SchoolBellSeeder extends Seeder
{
    public function run(): void
    {
        $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
        $schedules = [
            ['Bel Masuk', '07:00:00', 'masuk'],
            ['Bel Istirahat', '10:00:00', 'istirahat'],
            ['Bel Pulang', '13:00:00', 'pulang'],
        ];

        foreach ($days as $day) {
            foreach ($schedules as [$name, $time, $scheduleType]) {
                SchoolBell::factory()->create([
                    'name' => $name,
                    'day' => $day,
                    'time' => $time,
                    'duration_seconds' => 10,
                    'schedule_type' => $scheduleType,
                    'is_active' => true,
                ]);
            }
        }
    }
}
