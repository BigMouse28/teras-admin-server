<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentImport extends Model
{
    protected $fillable = [
        'uuid',
        'academic_year_id',
        'file_path',
        'original_name',
        'status',
        'summary',
        'failure_message',
    ];

    protected $casts = [
        'summary' => 'array',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
