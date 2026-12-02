@extends('admin.partials.f4_pdf_report', [
    'reportTitle' => 'DAFTAR MATA PELAJARAN & GURU PENGAMPU',
    'reportSubtitle' => 'Tahun Pelajaran ' . ($institution->academic_year ?? date('Y') . '/' . (date('Y') + 1)),
    'backRoute' => route('admin.subject.index', request()->query()),
])

@section('f4_content')
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-label">Total Mata Pelajaran</span>
            <span class="summary-value">{{ $subjects->count() }} Mapel</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Sudah Ada Guru Pengampu</span>
            <span class="summary-value">{{ $subjects->filter(fn ($s) => $s->teachers->isNotEmpty())->count() }}</span>
        </div>
    </div>

    <table class="f4-table">
        <thead>
            <tr>
                <th style="width: 34px;" class="text-center">No</th>
                <th style="width: 14%;">Kode</th>
                <th style="width: 30%;">Nama Mata Pelajaran</th>
                <th>Guru Pengampu</th>
                <th style="width: 65px;" class="text-center">KKM</th>
            </tr>
        </thead>
        <tbody>
            @forelse($subjects as $subject)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="font-bold">{{ $subject->code }}</td>
                    <td class="font-bold">{{ $subject->name }}</td>
                    <td>{{ $subject->teachers->pluck('name')->implode(', ') ?: '-' }}</td>
                    <td class="text-center font-bold">{{ $subject->kkm ?? 75 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Belum ada data mata pelajaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
