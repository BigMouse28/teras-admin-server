<?php

use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

final class StudentsImportTestSheet implements FromArray, WithTitle
{
    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private readonly array $rows,
        private readonly string $sheetTitle,
    ) {}

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }
}

final class StudentsImportTestWorkbook implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, StudentsImportTestSheet>  $sheets
     */
    public function __construct(private readonly array $sheets) {}

    /**
     * @return array<int, StudentsImportTestSheet>
     */
    public function sheets(): array
    {
        return $this->sheets;
    }
}

it('imports students from recognized sheets and reports duplicate and invalid rows', function () {
    AcademicYear::query()->create([
        'name' => '2026/2027',
        'is_active' => true,
    ]);

    $workbook = new StudentsImportTestWorkbook([
        new StudentsImportTestSheet([
            ['nama_lengkap', 'nis', 'nisn', 'jenis_kelamin', 'tanggal_lahir'],
            ['Siti Aminah', 'NIS-100', 'NISN-100', 'P', 45292],
            ['Siti Duplicate', 'NIS-100', 'NISN-200', 'P'],
            ['', 'NIS-300', 'NISN-300', 'L'],
        ], '1 Al Fajr'),
        new StudentsImportTestSheet([
            ['nama_lengkap', 'nis', 'nisn'],
            ['Ahmad Fauzi', 'NIS-400', 'NISN-400'],
        ], '2 An Nur'),
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'students.xlsx',
        Excel::raw($workbook, ExcelFormat::XLSX),
    );

    $response = $this->postJson('/api/students/import', ['file' => $file]);

    $response->assertOk()
        ->assertJsonPath('data.imported', 2)
        ->assertJsonPath('data.skipped', 1)
        ->assertJsonPath('data.failed', 1)
        ->assertJsonPath('data.errors.0.sheet', '1 Al Fajr')
        ->assertJsonPath('data.errors.0.row', 3)
        ->assertJsonPath('data.errors.1.sheet', '1 Al Fajr')
        ->assertJsonPath('data.errors.1.row', 4)
        ->assertJsonPath('data.errors.1.reason', 'Kolom nama_lengkap wajib diisi.');

    $this->assertDatabaseHas('students', [
        'nama_lengkap' => 'Siti Aminah',
        'nis' => 'NIS-100',
        'jenis_kelamin' => 'Perempuan',
    ]);
    expect(Student::query()->where('nis', 'NIS-100')->firstOrFail()->tanggal_lahir->toDateString())
        ->toBe('2024-01-01');
    $this->assertDatabaseHas('students', [
        'nama_lengkap' => 'Ahmad Fauzi',
        'nis' => 'NIS-400',
    ]);
    $this->assertDatabaseHas('student_sections', [
        'student_id' => Student::query()->where('nis', 'NIS-100')->value('id'),
        'section_id' => Section::query()->where('grade', 1)->where('name', 'Al Fajr')->value('id'),
        'status' => 'aktif',
    ]);
    $this->assertDatabaseHas('sections', [
        'grade' => 2,
        'name' => 'An Nur',
    ]);
});

it('returns 422 when the workbook contains an unknown sheet', function () {

    AcademicYear::query()->create([
        'name' => '2026/2027',
        'is_active' => true,
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'students.xlsx',
        Excel::raw(new StudentsImportTestWorkbook([
            new StudentsImportTestSheet([
                ['nama_lengkap', 'nis'],
                ['Siti Aminah', 'NIS-100'],
            ], 'Sheet1'),
        ]), ExcelFormat::XLSX),
    );

    $this->postJson('/api/students/import', ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    $this->assertDatabaseCount('students', 0);
    $this->assertDatabaseCount('sections', 0);
});

it('returns 422 when no unique active academic year exists', function () {

    $file = UploadedFile::fake()->createWithContent(
        'students.xlsx',
        Excel::raw(new StudentsImportTestWorkbook([
            new StudentsImportTestSheet([
                ['nama_lengkap', 'nis'],
                ['Siti Aminah', 'NIS-100'],
            ], '1 Al Fajr'),
        ]), ExcelFormat::XLSX),
    );

    $this->postJson('/api/students/import', ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('academic_year');

    $this->assertDatabaseCount('students', 0);
});

it('returns 422 when the upload is not an xlsx file', function () {

    $file = UploadedFile::fake()->createWithContent('students.csv', 'nama_lengkap,nis');

    $this->postJson('/api/students/import', ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');
});

it('returns 422 when the file field is missing', function () {
    $this->postJson('/api/students/import')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');
});
