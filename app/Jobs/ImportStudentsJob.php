<?php

namespace App\Jobs;

use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\StudentImport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportStudentsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $studentImportId) {}

    public function handle(): void
    {
        $studentImport = StudentImport::query()->findOrFail($this->studentImportId);
        $studentImport->update([
            'status' => 'processing',
            'failure_message' => null,
        ]);

        $academicYear = AcademicYear::query()->findOrFail($studentImport->academic_year_id);
        $absolutePath = Storage::disk('local')->path($studentImport->file_path);
        $import = new StudentsImport($academicYear);

        Excel::import($import, $absolutePath);

        $studentImport->update([
            'status' => 'completed',
            'summary' => $import->summary(),
        ]);

        Storage::disk('local')->delete($studentImport->file_path);
    }

    public function failed(?Throwable $exception): void
    {
        $studentImport = StudentImport::query()->find($this->studentImportId);

        if ($studentImport === null) {
            return;
        }

        $studentImport->update([
            'status' => 'failed',
            'failure_message' => 'Import gagal diproses. Periksa log aplikasi atau hubungi administrator.',
        ]);

        Storage::disk('local')->delete($studentImport->file_path);
    }
}
