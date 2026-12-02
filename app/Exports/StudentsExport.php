<?php

namespace App\Exports;

use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StudentsExport implements FromCollection, WithHeadings, WithMapping
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Student::with(['group' => fn ($q) => $q->withoutGlobalScope('created_by')])
            ->orderByRaw("CASE WHEN TRIM(COALESCE(kelas, '')) = '' THEN 1 ELSE 0 END ASC")
            ->orderByRaw('LOWER(TRIM(kelas)) ASC')
            ->orderByRaw('LOWER(name) ASC')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Jenis Kelamin',
            'NIS',
            'NISN',
            'Password',
            'Kelas',
            'Jurusan',
            'Kelompok',
        ];
    }

    public function map($student): array
    {
        return [
            $student->name,
            $student->gender,
            $student->nis,
            $student->nisn,
            '', // Password masked
            $student->kelas,
            $student->jurusan,
            $student->group->name ?? ($student->kelas ?? ''),
        ];
    }
}
