<?php

use App\Enums\UserRole;
use App\Models\SchoolBell;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $user = User::factory()->withRole(UserRole::Admin)->create();

    $this->actingAs($user);
});

test('index mengembalikan semua bel urut jam', function () {
    SchoolBell::factory()->create(['name' => 'Bel Siang', 'time' => '12:00']);
    SchoolBell::factory()->create(['name' => 'Bel Pagi', 'time' => '07:00']);

    $this->getJson('/api/school-bells')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Bel Pagi');
});

test('index memfilter bel aktif', function () {
    SchoolBell::factory()->create(['is_active' => true]);
    SchoolBell::factory()->create(['is_active' => false]);

    $this->getJson('/api/school-bells?is_active=1')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('store menyimpan dan menormalkan hari', function () {
    $this->postJson('/api/school-bells', [
        'name' => 'Bel Upacara',
        'day' => 'Senin',
        'time' => '07:00',
        'schedule_type' => 'Masuk',
    ])
        ->assertCreated()
        ->assertJsonPath('data.day', 'senin')
        ->assertJsonPath('data.schedule_type', 'masuk');
});

test('store menolak hari dan jam tidak valid', function () {
    $this->postJson('/api/school-bells', [
        'name' => 'Bel Salah',
        'day' => 'minggu',
        'time' => '7 pagi',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['day', 'time']);
});

test('show mengembalikan 404 untuk id yang tidak ada', function () {
    $this->getJson('/api/school-bells/99999')->assertNotFound();
});

test('update mengubah data bel', function () {
    $bell = SchoolBell::factory()->create();

    $this->patchJson("/api/school-bells/{$bell->id}", [
        'name' => 'Bel Baru',
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Bel Baru')
        ->assertJsonPath('data.is_active', false);
});

test('destroy menghapus bel secara soft delete', function () {
    $bell = SchoolBell::factory()->create();

    $this->deleteJson("/api/school-bells/{$bell->id}")->assertOk();

    $this->assertSoftDeleted('school_bells', ['id' => $bell->id]);
});

test('endpoint test bel: aktif 200, nonaktif 422', function () {
    $aktif = SchoolBell::factory()->create(['is_active' => true]);
    $this->postJson("/api/school-bells/{$aktif->id}/test")
        ->assertOk()
        ->assertJsonPath('data.id', $aktif->id);

    $nonaktif = SchoolBell::factory()->create(['is_active' => false]);
    $this->postJson("/api/school-bells/{$nonaktif->id}/test")
        ->assertStatus(422);
});