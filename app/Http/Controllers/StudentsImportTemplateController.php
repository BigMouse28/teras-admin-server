<?php

namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\Student;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class StudentsImportTemplateController extends Controller
{
    public function download(Request $request)
    {
        $spreadsheet = new Spreadsheet();

        // Mengambil daftar nama sheet dari StudentsImport.
        $sheetNames = StudentsImport::sheetNames();

        // Mengambil daftar kolom dari model Student.
        $headings = Student::make()->getFillable();

        foreach ($sheetNames as $index => $sheetName) {
            // Gunakan sheet bawaan untuk sheet pertama.
            $sheet = $index === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();

            $sheet->setTitle($sheetName);

            // Mengisi baris pertama dengan nama kolom.
            foreach ($headings as $columnIndex => $heading) {
                $column = Coordinate::stringFromColumnIndex(
                    $columnIndex + 1
                );

                $sheet->setCellValue(
                    $column . '1',
                    $heading
                );

                $sheet->getColumnDimension($column)
                    ->setAutoSize(true);
            }

            // Membuat heading menjadi tebal.
            $lastColumn = Coordinate::stringFromColumnIndex(
                count($headings)
            );

            $sheet->getStyle('A1:' . $lastColumn . '1')
                ->getFont()
                ->setBold(true);
        }

        // Mengunduh file Excel.
        return response()->streamDownload(
            function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');

                $spreadsheet->disconnectWorksheets();
            },
            'template-import-siswa.xlsx',
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }
}
