<?php

namespace App\Http\Controllers;

use App\Exports\StudentsTemplateExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class StudentsImportTemplateController extends Controller
{
    public function download(Request $request)
    {
        return Excel::download(
            new StudentsTemplateExport(),
            'template-import-siswa.xlsx'
        );
    }
}
