@extends('admin.partials.f4_pdf_report', [
    'reportTitle' => 'DAFTAR DATA GURU / PENGAJAR',
    'reportSubtitle' => 'Tahun Pelajaran ' . ($institution->academic_year ?? date('Y') . '/' . (date('Y') + 1)),
    'backRoute' => route('admin.teacher.index', request()->query()),
])

@section('f4_content')
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-label">Total Guru Ditampilkan</span>
            <span class="summary-value">{{ $teachers->count() }} Guru</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Akun Aktif</span>
            <span class="summary-value">{{ $stats['active'] }}</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Pending</span>
            <span class="summary-value">{{ $stats['pending'] }}</span>
        </div>
        <div class="summary-cell">
            <span class="summary-label">Suspended</span>
            <span class="summary-value">{{ $stats['suspended'] }}</span>
        </div>
    </div>

    <table class="f4-table">
        <thead>
            <tr>
                <th style="width: 34px;" class="text-center">No</th>
                <th style="width: 24%;">Nama Lengkap</th>
                <th style="width: 24%;">Email (Username)</th>
                <th>Mata Pelajaran Diampu</th>
                <th style="width: 75px;" class="text-center">Pengawas</th>
                <th style="width: 72px;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($teachers as $teacher)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="font-bold">{{ $teacher->name }}</td>
                    <td>{{ $teacher->email }}</td>
                    <td>
                        {{ $teacher->subjects->pluck('name')->implode(', ') ?: '-' }}
                        @if($teacher->relationLoaded('tags') && $teacher->tags->isNotEmpty())
                            <div class="text-muted">Tag: {{ $teacher->tags->pluck('name')->implode(', ') }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ $teacher->proctor_assignments_count > 0 ? $teacher->proctor_assignments_count . ' Sesi' : '-' }}
                    </td>
                    <td class="text-center">
                        @if($teacher->status === 'active')
                            <span class="status-pill status-active">Active</span>
                        @elseif($teacher->status === 'pending')
                            <span class="status-pill status-pending">Pending</span>
                        @else
                            <span class="status-pill status-suspended">{{ ucfirst($teacher->status) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada data guru yang sesuai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
