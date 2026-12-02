@extends('admin.partials.f4_pdf_report', [
    'reportTitle' => 'REKAPITULASI DATA KELOMPOK PESERTA (ROMBEL)',
    'reportSubtitle' => 'Ringkasan Jumlah Peserta Didik Berdasarkan Jenis Kelamin Per Kelas',
    'backRoute' => route('admin.student_group.index'),
])

@section('f4_content')
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-label">Total Kelompok / Kelas</span>
            <span class="summary-value">{{ $summary['total_groups'] }} Kelas</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Laki-laki (L)</span>
            <span class="summary-value">{{ $summary['total_male'] }} Siswa</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Perempuan (P)</span>
            <span class="summary-value">{{ $summary['total_female'] }} Siswi</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Total Peserta Terdaftar</span>
            <span class="summary-value">{{ $summary['total_students'] }} Peserta</span>
        </div>
    </div>

    <table class="f4-table">
        <thead>
            <tr>
                <th style="width: 36px;" class="text-center">No</th>
                <th>Nama Kelompok (Kelas)</th>
                <th style="width: 90px;" class="text-center">Laki-laki (L)</th>
                <th style="width: 95px;" class="text-center">Perempuan (P)</th>
                <th style="width: 95px;" class="text-center">Total Peserta</th>
                <th style="width: 130px;" class="text-center">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($groups as $group)
                @php
                    $maleCount = (int) ($group->male_count ?? 0);
                    $femaleCount = (int) ($group->female_count ?? 0);
                    $totalCount = (int) ($group->students_count ?? 0);
                    $unknownCount = max(0, $totalCount - $maleCount - $femaleCount);
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="font-bold">{{ $group->name }}</td>
                    <td class="text-center">{{ $maleCount }}</td>
                    <td class="text-center">{{ $femaleCount }}</td>
                    <td class="text-center font-bold">{{ $totalCount }}</td>
                    <td class="text-center text-muted">
                        @if($unknownCount > 0)
                            {{ $unknownCount }} belum isi JK
                        @else
                            Lengkap
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada data kelompok peserta.</td>
                </tr>
            @endforelse
        </tbody>
        @if($groups->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="2" class="text-right">TOTAL KESELURUHAN</td>
                    <td class="text-center">{{ $summary['total_male'] }}</td>
                    <td class="text-center">{{ $summary['total_female'] }}</td>
                    <td class="text-center">{{ $summary['total_students'] }}</td>
                    <td class="text-center text-muted">
                        @if($unassignedStudentsCount > 0)
                            +{{ $unassignedStudentsCount }} belum berkelas
                        @else
                            &mdash;
                        @endif
                    </td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
