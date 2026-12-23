<?php

use App\Jobs\ImportStudentsJob;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

function studentWorkbookForImport(array $sheets): UploadedFile
{
    $spreadsheet = new Spreadsheet;

    foreach ($sheets as $index => [$title, $rows]) {
        $worksheet = $index === 0
            ? $spreadsheet->getActiveSheet()
            : $spreadsheet->createSheet();

        $worksheet->setTitle($title);
        $worksheet->fromArray($rows, null, 'A1', true);
    }

    $path = tempnam(sys_get_temp_dir(), 'students-import-');

    try {
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
    } finally {
        unlink($path);
    }

    return UploadedFile::fake()->createWithContent('students.xlsx', $content);
}

it('queues a student import and returns per-sheet row results after processing', function () {
    Storage::fake('local');
    Queue::fake([ImportStudentsJob::class]);

    $academicYear = AcademicYear::create([
        'name' => '2026/2027',
        'is_active' => true,
    ]);

    $file = studentWorkbookForImport([
        [
            '1 Al Fajr',
            [
                ['nama_lengkap', 'nis', 'nisn', 'tanggal_lahir', 'ayah_nama'],
                ['Aisha Rahma', '1001', 'N1001', '2020-04-15', 'Ahmad Rahma'],
                ['Duplicate Aisha', '1001', 'N1002', '2020-04-16', null],
                ['Duplicate NISN', '1004', 'N1001', '2020-04-16', null],
                ['', '1003', 'N1003', '2020-04-17', null],
            ],
        ],
        [
            '2 An Nur',
            [
                ['nama_lengkap', 'nis', 'nisn', 'tanggal_lahir'],
                ['Bilal Yusuf', '2001', 'N2001', 45292],
            ],
        ],
        [
            '3 An Naml',
            [
                ['nama_lengkap'],
            ],
        ],
    ]);

    $response = $this->post('/api/students/import', ['file' => $file]);

    $response
        ->assertAccepted()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.status_url', '/api/students/imports/'.$response->json('data.id'));

    $studentImport = StudentImport::query()->firstOrFail();
    Storage::disk('local')->assertExists($studentImport->file_path);
    Queue::assertPushed(ImportStudentsJob::class, function (ImportStudentsJob $job) use ($studentImport): bool {
        return $job->studentImportId === $studentImport->id
            && $job->queue === 'student-imports';
    });

    (new ImportStudentsJob($studentImport->id))->handle();

    $this->getJson($response->json('data.status_url'))
        ->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.summary.succeeded', 2)
        ->assertJsonPath('data.summary.imported', 2)
        ->assertJsonPath('data.summary.skipped', 2)
        ->assertJsonPath('data.summary.failed', 1)
        ->assertJsonPath('data.summary.skipped_rows.0.sheet', '1 Al Fajr')
        ->assertJsonPath('data.summary.skipped_rows.0.row', 3)
        ->assertJsonPath('data.summary.skipped_rows.1.row', 4)
        ->assertJsonPath('data.summary.errors.0.sheet', '1 Al Fajr')
        ->assertJsonPath('data.summary.errors.0.row', 5)
        ->assertJsonPath('data.summary.errors.0.reason', 'Nama lengkap wajib diisi.')
        ->assertJsonPath('data.summary.errors.0.errors.nama_lengkap.0', 'Nama lengkap wajib diisi.');

    Storage::disk('local')->assertMissing($studentImport->file_path);

    $this->assertDatabaseHas('students', [
        'nama_lengkap' => 'Aisha Rahma',
        'nis' => '1001',
        'tanggal_lahir' => '2020-04-15 00:00:00',
        'ayah_nama' => 'Ahmad Rahma',
    ]);
    $this->assertDatabaseMissing('students', ['nama_lengkap' => 'Duplicate Aisha']);
    $this->assertDatabaseMissing('students', ['nama_lengkap' => 'Duplicate NISN']);
    $this->assertDatabaseHas('students', [
        'nama_lengkap' => 'Bilal Yusuf',
        'tanggal_lahir' => '2024-01-01 00:00:00',
    ]);

    $aisha = Student::query()->where('nis', '1001')->firstOrFail();
    $bilal = Student::query()->where('nis', '2001')->firstOrFail();
    $alFajr = Section::query()
        ->where('academic_year_id', $academicYear->id)
        ->where('grade', 1)
        ->where('name', 'Al Fajr')
        ->firstOrFail();
    $anNur = Section::query()
        ->where('academic_year_id', $academicYear->id)
        ->where('grade', 2)
        ->where('name', 'An Nur')
        ->firstOrFail();

    $this->assertDatabaseHas('student_sections', [
        'student_id' => $aisha->id,
        'section_id' => $alFajr->id,
        'status' => 'aktif',
    ]);
    $this->assertDatabaseHas('student_sections', [
        'student_id' => $bilal->id,
        'section_id' => $anNur->id,
        'status' => 'aktif',
    ]);
});

it('returns 422 when the import file is missing', function () {
    $this->postJson('/api/students/import')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');
});

it('returns 422 when no academic year is active', function () {
    Queue::fake();
    Storage::fake('local');

    $file = studentWorkbookForImport([
        [
            '1 Al Fajr',
            [
                ['nama_lengkap', 'nis'],
                ['Aisha Rahma', '1001'],
            ],
        ],
    ]);

    $this->post('/api/students/import', ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Tidak ada tahun ajaran aktif.')
        ->assertJsonPath('errors.academic_year.0', 'Tahun ajaran aktif diperlukan untuk mengimpor siswa.');

    $this->assertDatabaseCount('students', 0);
    $this->assertDatabaseCount('student_imports', 0);
    Queue::assertNothingPushed();
});

it('returns 404 when an import status identifier is unknown', function () {
    $this->getJson('/api/students/imports/00000000-0000-4000-8000-000000000000')
        ->assertNotFound();
});

it('reports failed imports without exposing internal exception details', function () {
    $studentImport = StudentImport::query()->create([
        'uuid' => (string) Str::uuid(),
        'academic_year_id' => AcademicYear::create([
            'name' => '2026/2027',
            'is_active' => true,
        ])->id,
        'file_path' => 'imports/missing.xlsx',
        'original_name' => 'students.xlsx',
        'status' => 'processing',
    ]);

    (new ImportStudentsJob($studentImport->id))->failed(new RuntimeException('private database details'));

    $this->getJson("/api/students/imports/{$studentImport->uuid}")
        ->assertOk()
        ->assertJsonPath('data.status', 'failed')
        ->assertJsonPath('data.error', 'Import gagal diproses. Periksa log aplikasi atau hubungi administrator.')
        ->assertJsonMissing(['private database details']);
});
