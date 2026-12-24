<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $eligibleUsers = User::query()
            ->whereIn('role', [UserRole::Guru->value, UserRole::Staff->value])
            ->inRandomOrder()
            ->get();
        $principal = User::query()
            ->where('role', UserRole::KepalaSekolah->value)
            ->firstOrFail();
        $employeeCount = fake()->numberBetween(600, min(1000, $eligibleUsers->count() + 1));

        foreach ($eligibleUsers->take($employeeCount - 1)->push($principal) as $user) {
            $attributes = match ($user->role) {
                UserRole::KepalaSekolah => ['category' => 'guru', 'jabatan' => 'Kepala Sekolah'],
                UserRole::Guru => ['category' => 'guru', 'jabatan' => 'Guru'],
                UserRole::Staff => ['category' => 'tendik', 'jabatan' => 'Staff'],
                UserRole::Admin => ['category' => 'non-satmikal', 'jabatan' => 'Staff'],
            };

            Employee::factory()->for($user)->create($attributes);
        }
    }
}
