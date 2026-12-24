<?php

namespace App\Imports;

use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSection;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Row;
use Maatwebsite\Excel\Validators\Failure;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StudentSheetImport implements OnEachRow, SkipsEmptyRows, SkipsOnFailure, WithHeadingRow, WithValidation
{
    /**
     * @var array<int, array{sheet: string, row: int, reason: string}>
     */
    private array $errors = [];

    /**
     * @var array<int, true>
     */
    private array $failedRows = [];

    private int $imported = 0;

    private int $skipped = 0;

    public function __construct(
        private readonly string $sheetName,
        private readonly int $grade,
        private readonly string $sectionName,
        private readonly AcademicYear $academicYear,
    ) {}

    // Awal proses pembaca dan mengolah satu baris.
    public function onRow(Row $row): void
    {
        $attributes = $this->prepareForValidation($row->toArray(), $row->getIndex());

        // pemeriksaan duplikasi NIS/NISN
        $duplicateField = collect(['nis', 'nisn'])->first(
            fn (string $field): bool => filled($attributes[$field] ?? null)
                && Student::withTrashed()->where($field, $attributes[$field])->exists()
        );

        if ($duplicateField !== null) {
            $this->skipped++;
            $this->errors[] = [
                'sheet' => $this->sheetName,
                'row' => $row->getIndex(),
                'reason' => "Duplikat berdasarkan kolom {$duplicateField}; baris dilewati.",
            ];

            return;
        }

        // Mencari atau membuat rombel
        $section = Section::query()->firstOrCreate([
            'academic_year_id' => $this->academicYear->id,
            'grade' => $this->grade,
            'name' => $this->sectionName,
        ]);

        // Membuat data siswa
        $student = Student::create($attributes);

        StudentSection::create([
            'student_id' => $student->id,
            'section_id' => $section->id,
            'status' => 'aktif',
        ]);

        $this->imported++;
    }

    /**
     * @return array<string, array<int, string>>
     */

    // Aturan validasi kolom
    public function rules(): array
    {
        $dateFields = [
            'tanggal_lahir',
            'ayah_tanggal_lahir',
            'ibu_tanggal_lahir',
            'wali_tanggal_lahir',
        ];
        $rules = [];

        foreach (Student::make()->getFillable() as $field) {
            $rules[$field] = $field === 'nama_lengkap'
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'];
        }

        foreach ($dateFields as $field) {
            $rules[$field] = ['nullable', 'date'];
        }

        $rules['jenis_kelamin'] = ['nullable', 'in:Laki-laki,Perempuan'];

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */

    // Merapikan nilai, tanggal, dan jenis kelamin
    public function prepareForValidation(array $row, int $index): array
    {
        $dateFields = [
            'tanggal_lahir',
            'ayah_tanggal_lahir',
            'ibu_tanggal_lahir',
            'wali_tanggal_lahir',
        ];

        foreach (Student::make()->getFillable() as $field) {
            $value = $row[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);
            } elseif (is_scalar($value) && ! is_bool($value)) {
                $value = (string) $value;
            }

            $row[$field] = $value === '' ? null : $value;

            if (in_array($field, $dateFields, true) && is_numeric($value)) {
                $excelDate = (float) $value;

                if ($excelDate >= 1 && $excelDate <= 2958465) {
                    $row[$field] = Date::excelToDateTimeObject($excelDate)->format('Y-m-d');
                }
            }
        }

        if (is_string($row['jenis_kelamin'] ?? null)) {
            $row['jenis_kelamin'] = match (strtolower($row['jenis_kelamin'])) {
                'l', 'laki laki', 'laki-laki' => 'Laki-laki',
                'p', 'perempuan' => 'Perempuan',
                default => $row['jenis_kelamin'],
            };
        }

        return $row;
    }

    // Mencatat baris yang gagal validasi 
    public function onFailure(Failure ...$failures): void
    {
        foreach ($failures as $failure) {
            $rowNumber = $failure->row();

            if (! isset($this->failedRows[$rowNumber])) {
                $this->failedRows[$rowNumber] = true;
                $this->errors[] = [
                    'sheet' => $this->sheetName,
                    'row' => $rowNumber,
                    'reason' => implode(' ', $failure->errors()),
                ];

                continue;
            }

            $errorIndex = array_key_last($this->errors);
            $this->errors[$errorIndex]['reason'] .= ' '.implode(' ', $failure->errors());
        }
    }

    /**
     * @return array{
     *     imported: int,
     *     skipped: int,
     *     failed: int,
     *     errors: list<array{sheet: string, row: int, reason: string}>
     * }
     */

    // Menyiapkan ringkasan hasil satu sheet
    public function summary(): array
    {
        return [
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'failed' => count($this->failedRows),
            'errors' => $this->errors,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function customValidationMessages(): array
    {
        return [
            'nama_lengkap.required' => 'Kolom nama_lengkap wajib diisi.',
            'nama_lengkap.string' => 'Kolom nama_lengkap harus berupa teks.',
            'jenis_kelamin.in' => 'Kolom jenis_kelamin hanya menerima Laki-laki, Perempuan, L, atau P.',
        ];
    }
}