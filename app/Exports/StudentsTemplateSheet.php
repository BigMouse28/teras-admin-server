<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class StudentsTemplateSheet implements Export, FromArray, WithHeadings, WithTitle
{
    private string $sheetName;

    public function __construct(string $sheetName)
    {
        $this->sheetName = $sheetName;
    }

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'nama_lengkap',
            'nis',
            'asal_sekolah',
            'nisn',
            'nik',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'kk',
            'alamat',
            'telepon',
            'ayah_nama',
            'ayah_nik',
            'ayah_pendidikan',
            'ayah_pekerjaan',
            'ayah_tempat_lahir',
            'ayah_tanggal_lahir',
            'ayah_penghasilan',
            'ayah_telepon',
            'ibu_nama',
            'ibu_nik',
            'ibu_pendidikan',
            'ibu_pekerjaan',
            'ibu_tempat_lahir',
            'ibu_tanggal_lahir',
            'ibu_penghasilan',
            'ibu_telepon',
            'wali_nama',
            'wali_nik',
            'wali_pendidikan',
            'wali_pekerjaan',
            'wali_tempat_lahir',
            'wali_tanggal_lahir',
            'wali_penghasilan',
            'wali_telepon',
        ];
    }

    public function title(): string
    {
        return $this->sheetName;
    }
}
