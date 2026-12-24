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
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin' => [
                'nullable',
                'string',
                Rule::in(['Laki-laki', 'Perempuan', 'Transgender']),
            ],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'section_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:255'],
            'sort' => [
                'sometimes',
                'string',
                Rule::in([
                    'id',
                    'nama_lengkap',
                    'nis',
                    'nisn',
                    'jenis_kelamin',
                    'asal_sekolah',
                    'tanggal_lahir',
                    'created_at',
                ]),
            ],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $query = Student::query();
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $studentQuery) use ($search): void {
                $studentQuery
                    ->where('nama_lengkap', 'like', '%'.$search.'%')
                    ->orWhere('nis', 'like', '%'.$search.'%')
                    ->orWhere('nisn', 'like', '%'.$search.'%');
            });
        }
        if (isset($filters['jenis_kelamin'])) {
            $query->where('jenis_kelamin', $filters['jenis_kelamin']);
        }
        if (isset($filters['asal_sekolah'])) {
            $query->where('asal_sekolah', $filters['asal_sekolah']);
        }
        if (isset($filters['section_id']) || isset($filters['status'])) {
            $query->whereHas(
                'studentSections',
                function (Builder $sectionQuery) use ($filters): void {
                    if (isset($filters['section_id'])) {
                        $sectionQuery->where('section_id', $filters['section_id']);
                    }
                    if (isset($filters['status'])) {
                        $sectionQuery->where('status', $filters['status']);
                    }
                },
            );
        }

        $sort = $filters['sort'] ?? 'nama_lengkap';
        $direction = $filters['direction'] ?? 'asc';
        $query->orderBy($sort, $direction);
        if ($sort !== 'id') {
            $query->orderBy('id', $direction);
        }
        $students = $query->paginate($filters['per_page'] ?? 15);
        return $this->paginatedResponse(
            $students,
            null,
            'Data siswa berhasil diambil',
        );
    }

    public function store(Request $request): JsonResponse
    {
    $data = $this->validateStudent($request);
    $student = Student::query()->create($data);
    return $this->successResponse(
        $student,
        'data siswa berhasil di save',
        201,
        );
    }

    public function show(string $id): JsonResponse
    {
    $student = Student::query()->findOrFail($id);
    return $this->successResponse(
        $student,
        'berhasil mengambil detail siswa',
    );
    }

    public function update(Request $request, string $id): JsonResponse
    {
    $student = Student::query()->findOrFail($id);
    $data = $this->validateStudent($request, $student);
    $student->update($data);
    return $this->successResponse(
        $student->refresh(),
        'data siswa berhasil di update',
        );
    }

    public function destroy(string $id): JsonResponse
    {
    $student = Student::query()->findOrFail($id);
    $student->delete();
    return $this->successResponse(
        null,
        'data siswa berhasil dihapus',
        );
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

        /**
        * @return array<string, mixed>
        */
        private function validateStudent(
            Request $request,
            ?Student $student = null,
        ): array {
            return $request->validate([
                'nama_lengkap' => [
                    $student === null ? 'required' : 'sometimes',
                    'required',
                    'string',
                    'max:255',
                ],
                'nis' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('students', 'nis')->ignore($student?->id),
                ],
                'nisn' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('students', 'nisn')->ignore($student?->id),
                ],
                'asal_sekolah' => ['nullable', 'string', 'max:255'],
                'nik' => ['nullable', 'string', 'max:255'],
                'jenis_kelamin' => [
                    'nullable',
                    'string',
                    Rule::in(['Laki-laki', 'Perempuan', 'Transgender']),
                ],
                'tempat_lahir' => ['nullable', 'string', 'max:255'],
                'tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
                'kk' => ['nullable', 'string', 'max:255'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'telepon' => ['nullable', 'string', 'max:255'],

                'ayah_nama' => ['nullable', 'string', 'max:255'],
                'ayah_nik' => ['nullable', 'string', 'max:255'],
                'ayah_pendidikan' => ['nullable', 'string', 'max:255'],
                'ayah_pekerjaan' => ['nullable', 'string', 'max:255'],
                'ayah_tempat_lahir' => ['nullable', 'string', 'max:255'],
                'ayah_tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
                'ayah_penghasilan' => ['nullable', 'string', 'max:255'],
                'ayah_telepon' => ['nullable', 'string', 'max:255'],

                'ibu_nama' => ['nullable', 'string', 'max:255'],
                'ibu_nik' => ['nullable', 'string', 'max:255'],
                'ibu_pendidikan' => ['nullable', 'string', 'max:255'],
                'ibu_pekerjaan' => ['nullable', 'string', 'max:255'],
                'ibu_tempat_lahir' => ['nullable', 'string', 'max:255'],
                'ibu_tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
                'ibu_penghasilan' => ['nullable', 'string', 'max:255'],
                'ibu_telepon' => ['nullable', 'string', 'max:255'],

                'wali_nama' => ['nullable', 'string', 'max:255'],
                'wali_nik' => ['nullable', 'string', 'max:255'],
                'wali_pendidikan' => ['nullable', 'string', 'max:255'],
                'wali_pekerjaan' => ['nullable', 'string', 'max:255'],
                'wali_tempat_lahir' => ['nullable', 'string', 'max:255'],
                'wali_tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
                'wali_penghasilan' => ['nullable', 'string', 'max:255'],
                'wali_telepon' => ['nullable', 'string', 'max:255'],
            ], [
                'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
                'nis.unique' => 'NIS sudah digunakan oleh siswa lain.',
                'nisn.unique' => 'NISN sudah digunakan oleh siswa lain.',
                'jenis_kelamin.in' => 'Jenis kelamin harus Laki-laki, Perempuan, atau Transgender.',
                '*.date_format' => 'Tanggal harus menggunakan format YYYY-MM-DD.',
            ]);
        }
}
