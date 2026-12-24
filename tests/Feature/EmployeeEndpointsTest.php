
<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

beforeEach(function () {
    $user = User::factory()->withRole(UserRole::Admin)->create();
    $this->actingAs($user);
});

test('employees index returns paginated employee data', function () {
    $response = $this->getJson('/api/employees');

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'data',
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ])
        ->assertJsonPath('message', 'Data guru berhasil diambil');
});

test('employees create requires a full name', function () {
    $response = $this->postJson('/api/employees', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_lengkap']);
});

test('employees show returns an existing employee', function () {
    $employee = Employee::create(['nama_lengkap' => 'Guru Tes']);

    $this->getJson("/api/employees/{$employee->id}")
        ->assertOk()
        ->assertJsonPath('data.nama_lengkap', 'Guru Tes');
});

test('employees update with PUT updates an existing employee', function () {
    $employee = Employee::create(['nama_lengkap' => 'Guru Lama']);

    $this->putJson("/api/employees/{$employee->id}", [
        'nama_lengkap' => 'Guru Baru',
    ])->assertOk()
        ->assertJsonPath('data.nama_lengkap', 'Guru Baru');
});

test('employees update with PATCH updates an existing employee', function () {
    $employee = Employee::create(['nama_lengkap' => 'Guru Lama']);

    $this->patchJson("/api/employees/{$employee->id}", [
        'nama_lengkap' => 'Guru Baru',
    ])->assertOk()
        ->assertJsonPath('data.nama_lengkap', 'Guru Baru');
});

test('employees delete removes an existing employee', function () {
    $employee = Employee::create(['nama_lengkap' => 'Guru Tes']);

    $this->deleteJson("/api/employees/{$employee->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Data guru berhasil dihapus');

    $this->assertSoftDeleted('employees', ['id' => $employee->id]);
});

test('list employees available for homeroom returns employee data', function () {
    $response = $this->getJson('/api/employees/available-for-homeroom');

    $response->assertOk()
        ->assertJsonPath(
            'message',
            'Data guru tersedia untuk wali kelas berhasil diambil'
        )
        ->assertJsonStructure(['message', 'data']);
});
