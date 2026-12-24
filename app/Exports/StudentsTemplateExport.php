<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentsTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $sheetNames = [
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

        $sheets = [];

        foreach ($sheetNames as $sheetName) {
            $sheets[] = new StudentsTemplateSheet($sheetName);
        }

        return $sheets;
    }
}
