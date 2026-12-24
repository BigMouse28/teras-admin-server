<?php

namespace App\Http\Controllers;

use App\Models\SchoolBell;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolBellController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SchoolBell::query();

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('day')) {
            $query->where('day', strtolower((string) $request->query('day')));
        }

        if ($request->filled('schedule_type')) {
            $query->where('schedule_type', strtolower((string) $request->query('schedule_type')));
        }

        $bells = $query->orderBy('time')->get();

        return response()->json([
            'message' => 'Daftar bel sekolah berhasil diambil',
            'data' => $bells->map(fn (SchoolBell $bell): array => $this->formatSchoolBell($bell))->values(),
        ]);
    }

    /**
     * Format a school bell model for JSON responses.
     */
    private function formatSchoolBell(SchoolBell $bell): array
    {
        return [
            'id' => $bell->id,
            'name' => $bell->name,
            'day' => $bell->day,
            'time' => substr((string) $bell->time, 0, 5),
            'duration_seconds' => (int) $bell->duration_seconds,
            'schedule_type' => $bell->schedule_type,
            'exception_date' => $bell->exception_date?->toDateString(),
            'is_active' => (bool) $bell->is_active,
            'created_at' => $bell->created_at?->toISOString(),
            'updated_at' => $bell->updated_at?->toISOString(),
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $this->normalizeLowercaseFields($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'day' => ['nullable', 'string', Rule::in(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'])],
            'time' => ['required', 'date_format:H:i'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'schedule_type' => ['nullable', 'string', Rule::in(['masuk', 'istirahat', 'pulang'])],
            'exception_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ], $this->validationMessages());

        $data['duration_seconds'] ??= 0;
        $data['is_active'] ??= true;

        $bell = SchoolBell::create($data);

        return response()->json([
            'message' => 'Bel sekolah berhasil disimpan',
            'data' => $this->formatSchoolBell($bell),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $bell = SchoolBell::find($id);

        if ($bell === null) {
            return $this->notFoundResponse();
        }

        return response()->json([
            'message' => 'Detail bel sekolah berhasil diambil',
            'data' => $this->formatSchoolBell($bell),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $bell = SchoolBell::find($id);

        if ($bell === null) {
            return $this->notFoundResponse();
        }

        $this->normalizeLowercaseFields($request);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'day' => ['sometimes', 'nullable', 'string', Rule::in(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'])],
            'time' => ['sometimes', 'required', 'date_format:H:i'],
            'duration_seconds' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3600'],
            'schedule_type' => ['sometimes', 'nullable', 'string', Rule::in(['masuk', 'istirahat', 'pulang'])],
            'exception_date' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ], $this->validationMessages());

        $bell->update($data);

        return response()->json([
            'message' => 'Bel sekolah berhasil diperbarui',
            'data' => $this->formatSchoolBell($bell->refresh()),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $bell = SchoolBell::find($id);

        if ($bell === null) {
            return $this->notFoundResponse();
        }

        $bell->delete();

        return response()->json([
            'message' => 'Bel sekolah berhasil dihapus',
            'data' => null,
        ]);
    }

    /**
     * Simulate ringing a school bell.
     */
    public function test(Request $request, string $id): JsonResponse
    {
        $bell = SchoolBell::find($id);

        if ($bell === null) {
            return $this->notFoundResponse();
        }

        if (! $bell->is_active) {
            return response()->json([
                'message' => 'Bel sekolah sedang nonaktif.',
                'data' => null,
            ], 422);
        }

        return response()->json([
            'message' => 'Bel sekolah berhasil diuji.',
            'data' => [
                'id' => $bell->id,
                'name' => $bell->name,
                'time' => substr((string) $bell->time, 0, 5),
                'duration_seconds' => (int) $bell->duration_seconds,
                'schedule_type' => $bell->schedule_type,
                'played_at' => now()->toISOString(),
            ],
        ]);
    }

    /**
     * Lowercase enum-like fields before validation so input is case-insensitive.
     */
    private function normalizeLowercaseFields(Request $request): void
    {
        if ($request->filled('day')) {
            $request->merge(['day' => strtolower((string) $request->input('day'))]);
        }

        if ($request->filled('schedule_type')) {
            $request->merge(['schedule_type' => strtolower((string) $request->input('schedule_type'))]);
        }
    }

    /**
     * Shared validation messages.
     *
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.required' => 'Nama jadwal wajib diisi.',
            'day.in' => 'Hari harus senin sampai sabtu.',
            'time.required' => 'Jam wajib diisi.',
            'time.date_format' => 'Format jam harus HH:MM, contoh 07:15.',
            'duration_seconds.integer' => 'Durasi harus berupa angka.',
            'duration_seconds.min' => 'Durasi tidak boleh negatif.',
            'schedule_type.in' => 'Tipe jadwal harus masuk, istirahat, atau pulang.',
            'exception_date.date' => 'Tanggal pengecualian tidak valid.',
            'is_active.boolean' => 'Status aktif harus bernilai boolean.',
        ];
    }

    private function notFoundResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Bel sekolah tidak ditemukan.',
            'data' => null,
        ], 404);
    }
}