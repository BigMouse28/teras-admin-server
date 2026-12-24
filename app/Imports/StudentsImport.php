<?php

namespace App\Imports;

use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

class StudentsImport implements Import, SkipsUnknownSheets, ToCollection, WithEvents, WithHeadingRow, WithMultipleSheets
{
    private const STUDENT_FIELDS = [
        'nama_lengkap',
        'nis',
        'asal_sekolah',
        'nisn',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'kk',
        'alamat',
        'telepon',
        'ayah_nama',
        'ayah_nik',
        'ayah_pendidikan',
        'ayah_pekerjaan',
        'ayah_tempat_lahir',
        'ayah_tanggal_lahir',
        'ayah_penghasilan',
        'ayah_telepon',
        'ibu_nama',
        'ibu_nik',
        'ibu_pendidikan',
        'ibu_pekerjaan',
        'ibu_tempat_lahir',
        'ibu_tanggal_lahir',
        'ibu_penghasilan',
        'ibu_telepon',
        'wali_nama',
        'wali_nik',
        'wali_pendidikan',
        'wali_pekerjaan',
        'wali_tempat_lahir',
        'wali_tanggal_lahir',
        'wali_penghasilan',
        'wali_telepon',
    ];

    private const DATE_FIELDS = [
        'tanggal_lahir',
        'ayah_tanggal_lahir',
        'ibu_tanggal_lahir',
        'wali_tanggal_lahir',
    ];

    protected string $currentSheet = '';

    protected ?Section $currentSection = null;

    /**
     * @var array<string, array{sheet: string, row: int, reason: string, errors: array<string, list<string>>}>
     */
    protected array $rowErrors = [];

    /**
     * @var list<array{sheet: string, row: int, reason: string}>
     */
    protected array $skippedRows = [];

    protected int $succeeded = 0;

    public function __construct(private readonly AcademicYear $academicYear) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $attributes = array_intersect_key(
                $row->toArray(),
                array_flip(self::STUDENT_FIELDS),
            );
            $attributes = $this->prepareForValidation($attributes);

            if ($this->isEmptyRow($attributes)) {
                continue;
            }

            $validator = Validator::make(
                $attributes,
                $this->validationRules(),
                $this->validationMessages(),
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $attribute => $messages) {
                    $this->addRowError($rowNumber, $attribute, $messages);
                }

                continue;
            }

            $attributes = $validator->validated();
            $nis = $attributes['nis'] ?? null;
            $nisn = $attributes['nisn'] ?? null;

            if (($nis !== null || $nisn !== null) && $this->studentAlreadyExists($nis, $nisn)) {
                $this->skippedRows[] = [
                    'sheet' => $this->currentSheet,
                    'row' => $rowNumber,
                    'reason' => 'Siswa dengan NIS atau NISN yang sama sudah ada.',
                ];

                continue;
            }

            try {
                DB::transaction(function () use ($attributes): void {
                    $student = Student::create($attributes);
                    $student->studentSections()->create([
                        'section_id' => $this->currentSection()->id,
                        'status' => 'aktif',
                    ]);
                });

                $this->succeeded++;
            } catch (QueryException $exception) {
                Log::warning('A student import row could not be saved.', [
                    'sheet' => $this->currentSheet,
                    'row' => $rowNumber,
                    'exception' => $exception::class,
                ]);

                $this->addRowError(
                    $rowNumber,
                    'database',
                    ['Gagal menyimpan data siswa karena kendala database.'],
                );
            }
        }
    }

    private function validationRules(): array
    {
        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:255'],
        ];

        foreach (array_diff(self::STUDENT_FIELDS, ['nama_lengkap']) as $field) {
            $rules[$field] = in_array($field, self::DATE_FIELDS, true)
                ? ['nullable', 'date']
                : ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        $messages = [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.string' => 'Nama lengkap harus berupa teks.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 255 karakter.',
        ];

        foreach (array_diff(self::STUDENT_FIELDS, ['nama_lengkap']) as $field) {
            $messages["{$field}.string"] = 'Data siswa harus berupa teks.';
            $messages["{$field}.max"] = 'Data siswa maksimal :max karakter.';

            if (in_array($field, self::DATE_FIELDS, true)) {
                $messages["{$field}.date"] = 'Tanggal tidak valid.';
            }
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function prepareForValidation(array $row): array
    {
        foreach (self::STUDENT_FIELDS as $field) {
            $value = $row[$field] ?? null;

            if ($value === null) {
                continue;
            }

            if (in_array($field, self::DATE_FIELDS, true) && is_numeric($value)) {
                try {
                    $value = Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
                } catch (Throwable) {
                    $value = (string) $value;
                }
            } elseif ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d');
            } elseif (is_scalar($value)) {
                $value = trim((string) $value);
            }

            $row[$field] = $value === '' ? null : $value;
        }

        return $row;
    }

    private function isEmptyRow(array $attributes): bool
    {
        return count(array_filter(
            $attributes,
            fn (mixed $value): bool => $value !== null && $value !== '',
        )) === 0;
    }

    /**
     * @return array{
     *     succeeded: int,
     *     imported: int,
     *     skipped: int,
     *     failed: int,
     *     skipped_rows: list<array{sheet: string, row: int, reason: string}>,
     *     errors: list<array{sheet: string, row: int, reason: string, errors: array<string, list<string>>}>
     * }
     */
    public function summary(): array
    {
        return [
            'succeeded' => $this->succeeded,
            'imported' => $this->succeeded,
            'skipped' => count($this->skippedRows),
            'failed' => count($this->rowErrors),
            'skipped_rows' => $this->skippedRows,
            'errors' => array_values($this->rowErrors),
        ];
    }

    private function studentAlreadyExists(?string $nis, ?string $nisn): bool
    {
        return Student::withTrashed()
            ->where(function ($query) use ($nis, $nisn): void {
                if ($nis !== null) {
                    $query->where('nis', $nis);
                }

                if ($nisn !== null) {
                    if ($nis !== null) {
                        $query->orWhere('nisn', $nisn);
                    } else {
                        $query->where('nisn', $nisn);
                    }
                }
            })
            ->exists();
    }

    private function currentSection(): Section
    {
        if ($this->currentSection === null) {
            preg_match('/^([1-6])\s+(.+)$/u', $this->currentSheet, $matches);

            $this->currentSection = Section::query()->firstOrCreate([
                'academic_year_id' => $this->academicYear->id,
                'grade' => (int) $matches[1],
                'name' => $matches[2],
            ]);
        }

        return $this->currentSection;
    }

    /**
     * @param  list<string>  $messages
     */
    private function addRowError(int $row, string $attribute, array $messages): void
    {
        $key = "{$this->currentSheet}:{$row}";

        $this->rowErrors[$key] ??= [
            'sheet' => $this->currentSheet,
            'row' => $row,
            'reason' => '',
            'errors' => [],
        ];

        $this->rowErrors[$key]['errors'][$attribute] = array_values(array_unique([
            ...($this->rowErrors[$key]['errors'][$attribute] ?? []),
            ...$messages,
        ]));
        $this->rowErrors[$key]['reason'] = implode(' ', array_unique(array_merge(
            ...array_values($this->rowErrors[$key]['errors']),
        )));
    }

    // Daftar nama sheet yang dikenali
    public static function sheetNames(): array
    {
        return [
            '1 Al Fajr',
            '1 Al Qomar',
            '1 Ad Dhuha',
            '2 Al Bayyinah',
            '2 An Nur',
            '2 Al Kautsar',
            '2 Al Lail',
            '3 An Naml',
            '3 An Nahl',
            '3 Al Ashr',
            '3 Al Fill',
            '3 Al Ankabut',
            '4 Al Qolam',
            '4 Al Buruj',
            '4 Al Anfal',
            '4 Al Mulk',
            '5 Al Hijr',
            '5 As Syams',
            '5 Al Ahqaf',
            '5 At Thur',
            '6 Ar Rahman',
            '6 Al Insan',
            '6 As Saff',
        ];
    }

    public function onUnknownSheet(string|int $sheetName): void
    {
        // A workbook may include only the class sheets being imported.
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $this->currentSheet = $event->getSheet()->getDelegate()->getTitle();
                $this->currentSection = null;
            },
        ];

        foreach ($this->sheetImports as $sheetImport) {
            $sheetSummary = $sheetImport->summary();
            $summary['imported'] += $sheetSummary['imported'];
            $summary['skipped'] += $sheetSummary['skipped'];
            $summary['failed'] += $sheetSummary['failed'];
            array_push($summary['errors'], ...$sheetSummary['errors']);
        }

        return $summary;
    }
}
