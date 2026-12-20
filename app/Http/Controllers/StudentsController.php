<?php

namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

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

        $import = new StudentsImport($academicYear);

        Excel::import($import, $request->file('file'));

        return response()->json([
            'message' => 'Import siswa selesai.',
            'data' => $import->summary(),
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
