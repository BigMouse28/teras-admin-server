<?php

namespace App\Http\Controllers;

use App\Models\DailyNote;
use App\Http\Requests\StoreDailyNoteRequest;
use App\Http\Requests\UpdateDailyNoteRequest;
use App\Http\Resources\DailyNoteResource;
use App\Models\AcademicYear;
use App\Models\DailyNote;
use App\Models\Employee;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DailyNoteController extends Controller
{
    /**
     * Display a listing of daily notes with optional filters and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = DailyNote::query()->with(['student', 'section', 'employee', 'academicYear']);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->integer('section_id'));
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->integer('academic_year_id'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->string('date')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $perPage = max(1, min(100, $request->integer('per_page', 15)));
        $notes = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Data catatan harian berhasil diambil',
            'data' => $notes->items(),
            'meta' => [
                'current_page' => $notes->currentPage(),
                'last_page' => $notes->lastPage(),
                'per_page' => $notes->perPage(),
                'total' => $notes->total(),
            ],
        ]);
    }

    /**
     * Store a newly created daily note in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
            'date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category' => ['nullable', 'string', Rule::in(['akademik', 'perilaku', 'kesehatan'])],
            'status' => ['nullable', 'string', Rule::in(['draft', 'published'])],
        ]);

        $validated['status'] ??= 'draft';

        $dailyNote = DailyNote::create($validated)
            ->load(['student', 'section', 'employee', 'academicYear']);

        return response()->json([
            'message' => 'Catatan harian berhasil ditambahkan',
            'data' => $dailyNote,
        ], 201);
    }

    /**
     * Update the specified daily note in storage.
     */
    public function show(string $id): JsonResponse
    {
        $dailyNote = DailyNote::with(['student', 'section', 'employee', 'academicYear'])
            ->find($id);

        if ($dailyNote === null) {
            return response()->json([
                'message' => 'Catatan harian tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail catatan harian berhasil diambil',
            'data' => $dailyNote,
        ]);
    }

    /**
     * Soft delete the specified daily note from storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $dailyNote = DailyNote::find($id);

        if ($dailyNote === null) {
            return response()->json([
                'message' => 'Catatan harian tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'student_id' => ['sometimes', 'nullable', 'integer', Rule::exists('students', 'id')],
            'section_id' => ['sometimes', 'nullable', 'integer', Rule::exists('sections', 'id')],
            'employee_id' => ['sometimes', 'nullable', 'integer', Rule::exists('employees', 'id')],
            'academic_year_id' => ['sometimes', 'nullable', 'integer', Rule::exists('academic_years', 'id')],
            'date' => ['sometimes', 'required', 'date'],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'category' => ['sometimes', 'nullable', 'string', Rule::in(['akademik', 'perilaku', 'kesehatan'])],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['draft', 'published'])],
        ]);

        $dailyNote->update($validated);
        $dailyNote->refresh()->load(['student', 'section', 'employee', 'academicYear']);

        return response()->json([
            'message' => 'Catatan harian berhasil diperbarui',
            'data' => $dailyNote,
        ]);
    }

    /**
     * Resolve academic year ID from the given section or the active academic year.
     */
    public function destroy(string $id): JsonResponse
    {
        $dailyNote = DailyNote::find($id);

        if ($dailyNote === null) {
            return response()->json([
                'message' => 'Catatan harian tidak ditemukan',
            ], 404);
        }

        $dailyNote->delete();

        return response()->json([
            'message' => 'Catatan harian berhasil dihapus',
            'data' => null,
        ]);
    }
}