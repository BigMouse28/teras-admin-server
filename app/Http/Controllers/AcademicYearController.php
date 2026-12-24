<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicYearController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AcademicYear::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->string('search')->trim().'%');
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $allowedSorts = ['id', 'name', 'date_start', 'date_end', 'is_active', 'created_at'];
        $sort = in_array($request->query('sort'), $allowedSorts, true) ? (string) $request->query('sort') : 'name';
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $academicYears = $query
            ->orderBy($sort, $direction)
            ->paginate(max(1, min(100, $request->integer('per_page', 15))));

        return response()->json([
            'message' => 'Data tahun ajaran berhasil diambil',
            'data' => $academicYears->items(),
            'meta' => [
                'current_page' => $academicYears->currentPage(),
                'last_page' => $academicYears->lastPage(),
                'per_page' => $academicYears->perPage(),
                'total' => $academicYears->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateAcademicYear($request);
        $data['is_active'] ??= false;

        $academicYear = DB::transaction(function () use ($data): AcademicYear {
            if ($data['is_active']) {
                AcademicYear::where('is_active', true)->update(['is_active' => false]);
            }

            return AcademicYear::create($data)->refresh();
        });

        return response()->json([
            'message' => 'Data tahun ajaran berhasil disimpan',
            'data' => $academicYear,
        ], 201);
    }

    public function show(AcademicYear $academicYear): JsonResponse
    {
        return response()->json([
            'message' => 'Detail tahun ajaran berhasil diambil',
            'data' => $academicYear,
        ]);
    }

    public function update(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $data = $this->validateAcademicYear($request, $academicYear);

        DB::transaction(function () use ($academicYear, $data): void {
            if ($data['is_active'] ?? false) {
                AcademicYear::where('id', '!=', $academicYear->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $academicYear->update($data);
        });

        return response()->json([
            'message' => 'Data tahun ajaran berhasil diperbarui',
            'data' => $academicYear->refresh(),
        ]);
    }

    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        $academicYear->delete();

        return response()->json([
            'message' => 'Data tahun ajaran berhasil dihapus',
            'data' => null,
        ]);
    }

    public function activate(AcademicYear $academicYear): JsonResponse
    {
        DB::transaction(function () use ($academicYear): void {
            AcademicYear::where('id', '!=', $academicYear->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $academicYear->update(['is_active' => true]);
        });

        return response()->json([
            'message' => 'Tahun ajaran berhasil diaktifkan',
            'data' => $academicYear->refresh(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAcademicYear(Request $request, ?AcademicYear $academicYear = null): array
    {
        $uniqueName = Rule::unique('academic_years', 'name')
            ->whereNull('deleted_at')
            ->ignore($academicYear?->id);

        $validated = $request->validate([
            'name' => [$academicYear === null ? 'required' : 'sometimes', 'required', 'string', 'max:255', $uniqueName],
            'date_start' => ['nullable', 'date'],
            'date_end' => ['nullable', 'date', 'after_or_equal:date_start'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Nama tahun ajaran wajib diisi.',
            'name.unique' => 'Nama tahun ajaran sudah terdaftar.',
            'date_start.date' => 'Format tanggal mulai tidak valid.',
            'date_end.date' => 'Format tanggal selesai tidak valid.',
            'date_end.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'is_active.boolean' => 'Status aktif harus berupa nilai boolean.',
        ]);

        $startDate = $validated['date_start'] ?? $academicYear?->date_start;
        $endDate = $validated['date_end'] ?? $academicYear?->date_end;

        if ($startDate !== null && $endDate !== null && Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            throw ValidationException::withMessages([
                'date_end' => ['Tanggal selesai harus sama dengan atau setelah tanggal mulai.'],
            ]);
        }

        return $validated;
    }
}