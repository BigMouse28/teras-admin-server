<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nama_lengkap' => fake()->name(),
            'title_depan' => fake()->optional()->randomElement(['Dr.', 'Ir.', 'H.']),
            'title_belakang' => fake()->optional()->randomElement(['S.Pd.', 'M.Pd.']),
            'category' => fake()->randomElement(['guru', 'tendik', 'non-satmikal']),
            'nik' => fake()->numerify('################'),
            'nip' => fake()->optional()->numerify('##################'),
            'nuptk' => fake()->optional()->numerify('################'),
            'niy' => fake()->optional()->numerify('########'),
            'jenis_kelamin' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-60 years', '-25 years')->format('Y-m-d'),
            'alamat' => fake()->address(),
            'telepon' => fake()->phoneNumber(),
            'pendidikan_terakhir' => fake()->randomElement(['S1', 'S2', 'S3']),
            'jabatan' => fake()->randomElement(['Guru', 'Kepala Sekolah', 'Staff']),
            'tmt_jabatan' => fake()->dateTimeBetween('-20 years', 'now')->format('Y-m-d'),
            'is_active' => true,
        ];
    }
}
