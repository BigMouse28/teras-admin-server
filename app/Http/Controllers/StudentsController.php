<?php

namespace App\Http\Controllers;

use App\Jobs\ImportStudentsJob;
use App\Models\AcademicYear;
use App\Models\StudentImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class StudentsController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['message' => 'Success', 'data' => []]);
    }

    public function store(Request $request)
    {
        return response()->json(['message' => 'Success', 'data' => null], 201);
    }

    public function show(string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    public function update(Request $request, string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    public function destroy(string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:10240'],
        ]);

        $academicYear = AcademicYear::query()
            ->where('is_active', true)
            ->first();

        if ($academicYear === null) {
            return response()->json([
                'message' => 'Tidak ada tahun ajaran aktif.',
                'errors' => [
                    'academic_year' => ['Tahun ajaran aktif diperlukan untuk mengimpor siswa.'],
                ],
            ], 422);
        }

        $file = $request->file('file');
        $filePath = $file->store('imports', 'local');

        if ($filePath === false) {
            throw new RuntimeException('The student import file could not be stored.');
        }

        $studentImport = StudentImport::query()->create([
            'uuid' => (string) Str::uuid(),
            'academic_year_id' => $academicYear->id,
            'file_path' => $filePath,
            'original_name' => $file->getClientOriginalName(),
            'status' => 'pending',
        ]);

        try {
            ImportStudentsJob::dispatch($studentImport->id)
                ->onQueue('student-imports');
        } catch (Throwable $exception) {
            $studentImport->update([
                'status' => 'failed',
                'failure_message' => 'Import tidak dapat dimasukkan ke antrean.',
            ]);
            Storage::disk('local')->delete($filePath);

            throw $exception;
        }

        return response()->json([
            'message' => 'Import siswa diterima dan sedang diproses.',
            'data' => [
                'id' => $studentImport->uuid,
                'status' => $studentImport->status,
                'status_url' => route('students.imports.show', $studentImport, absolute: false),
            ],
        ], 202);
    }

    public function importStatus(StudentImport $studentImport): JsonResponse
    {
        return response()->json([
            'message' => 'Status import siswa.',
            'data' => [
                'id' => $studentImport->uuid,
                'status' => $studentImport->status,
                'summary' => $studentImport->summary,
                'error' => $studentImport->failure_message,
                'created_at' => $studentImport->created_at,
                'updated_at' => $studentImport->updated_at,
            ],
        ]);
    }

    public function sections(string $student)
    {
        return response()->json(['message' => 'Success', 'data' => []]);
    }

    public function attachSection(Request $request, string $student)
    {
        return response()->json(['message' => 'Success', 'data' => null], 201);
    }
}
