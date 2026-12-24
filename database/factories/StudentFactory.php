<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_lengkap' => fake()->name(),
            'nis' => fake()->unique()->numerify('########'),
            'asal_sekolah' => fake()->randomElement(['TK', 'SD', 'SMP']),
            'nisn' => fake()->unique()->numerify('##########'),
            'nik' => fake()->numerify('################'),
            'jenis_kelamin' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-15 years', '-6 years')->format('Y-m-d'),
            'kk' => fake()->numerify('################'),
            'alamat' => fake()->address(),
            'telepon' => fake()->phoneNumber(),
            'ayah_nama' => fake()->name('male'),
            'ayah_nik' => fake()->numerify('################'),
            'ayah_pendidikan' => fake()->randomElement(['SMA', 'D3', 'S1', 'S2']),
            'ayah_pekerjaan' => fake()->jobTitle(),
            'ayah_tempat_lahir' => fake()->city(),
            'ayah_tanggal_lahir' => fake()->dateTimeBetween('-65 years', '-25 years')->format('Y-m-d'),
            'ayah_penghasilan' => fake()->randomElement(['< 2 juta', '2-5 juta', '> 5 juta']),
            'ayah_telepon' => fake()->phoneNumber(),
            'ibu_nama' => fake()->name('female'),
            'ibu_nik' => fake()->numerify('################'),
            'ibu_pendidikan' => fake()->randomElement(['SMA', 'D3', 'S1', 'S2']),
            'ibu_pekerjaan' => fake()->jobTitle(),
            'ibu_tempat_lahir' => fake()->city(),
            'ibu_tanggal_lahir' => fake()->dateTimeBetween('-65 years', '-25 years')->format('Y-m-d'),
            'ibu_penghasilan' => fake()->randomElement(['< 2 juta', '2-5 juta', '> 5 juta']),
            'ibu_telepon' => fake()->phoneNumber(),
            'wali_nama' => fake()->name(),
            'wali_nik' => fake()->numerify('################'),
            'wali_pendidikan' => fake()->randomElement(['SMA', 'D3', 'S1', 'S2']),
            'wali_pekerjaan' => fake()->jobTitle(),
            'wali_tempat_lahir' => fake()->city(),
            'wali_tanggal_lahir' => fake()->dateTimeBetween('-70 years', '-25 years')->format('Y-m-d'),
            'wali_penghasilan' => fake()->randomElement(['< 2 juta', '2-5 juta', '> 5 juta']),
            'wali_telepon' => fake()->phoneNumber(),
        ];
    }
}
