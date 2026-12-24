<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $userCount = fake()->numberBetween(800, 1000);

        User::factory()->withRole(UserRole::Admin)->create();
        User::factory()->withRole(UserRole::KepalaSekolah)->create();

        for ($number = 2; $number < $userCount; $number++) {
            User::factory()
                ->withRole(fake()->randomElement([UserRole::Guru, UserRole::Staff]))
                ->create();
        }
    }
}
