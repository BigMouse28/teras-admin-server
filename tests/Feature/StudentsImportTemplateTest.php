
<?php

use App\Models\User;

test('authenticated user can download student import Excel template', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get('/api/students/import/template');

    $response->assertOk();

    expect($response->headers->get('content-type'))
        ->toContain('spreadsheetml.sheet');

    expect($response->headers->get('content-disposition'))
        ->toContain('template-import-siswa.xlsx');
});
