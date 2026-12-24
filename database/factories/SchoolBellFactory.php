<?php

namespace Database\Factories;

use App\Models\SchoolBell;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolBell>
 */
class SchoolBellFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $schedule = fake()->randomElement([
            ['Bel Masuk', 'masuk', '07:00'],
            ['Bel Istirahat', 'istirahat', '10:00'],
            ['Bel Pulang', 'pulang', '13:00'],
        ]);

        return [
            'name' => $schedule[0],
            'day' => fake()->randomElement(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu']),
            'time' => $schedule[2],
            'duration_seconds' => fake()->numberBetween(0, 30),
            'schedule_type' => $schedule[1],
            'exception_date' => null,
            'is_active' => true,
        ];
    }
}
