@extends('admin.partials.f4_pdf_report', [
    'reportTitle' => 'DAFTAR DATA PESERTA UJIAN',
    'reportSubtitle' => $selectedGroup ? ('Kelompok / Kelas: ' . $selectedGroup->name) : (request('kelas') ? ('Kelas: ' . request('kelas')) : 'Semua Kelompok / Kelas'),
    'backRoute' => route('admin.student.index', request()->query()),
])

@section('f4_content')
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-label">Total Peserta</span>
            <span class="summary-value">{{ $summary['total'] }} Siswa</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Laki-laki (L)</span>
            <span class="summary-value">{{ $summary['male'] }}</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Perempuan (P)</span>
            <span class="summary-value">{{ $summary['female'] }}</span>
        </div>
    </div>

    <table class="f4-table">
        <thead>
            <tr>
                <th style="width: 34px;" class="text-center">No</th>
                <th style="width: 16%;">NIS</th>
                <th>Nama Lengkap</th>
                <th style="width: 36px;" class="text-center">JK</th>
                <th style="width: 16%;">Kelas / Kelompok</th>
                <th style="width: 18%;">Ruangan Ujian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $student)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $student->nis ?? '-' }}</td>
                    <td class="font-bold">{{ $student->name }}</td>
                    <td class="text-center">{{ $student->gender ?? '-' }}</td>
                    <td>{{ $student->group->name ?? ($student->kelas ?: '-') }}</td>
                    <td>{{ $student->examRoom->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada data peserta yang sesuai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
