@extends('admin.partials.f4_pdf_report', [
    'reportTitle' => 'DAFTAR DATA OPERATOR LEMBAGA',
    'reportSubtitle' => 'Tahun Pelajaran ' . ($institution->academic_year ?? date('Y') . '/' . (date('Y') + 1)),
    'backRoute' => route('admin.operator.index', request()->query()),
])

@section('f4_content')
    <div class="summary-strip">
        <div class="summary-cell">
            <span class="summary-label">Total Operator</span>
            <span class="summary-value">{{ $operators->count() }} Akun</span>
        </div>
    </div>

    <table class="f4-table">
        <thead>
            <tr>
                <th style="width: 36px;" class="text-center">No</th>
                <th>Nama Lengkap</th>
                <th>Email (Username)</th>
                <th style="width: 90px;" class="text-center">Status</th>
                <th style="width: 110px;" class="text-center">Terdaftar</th>
            </tr>
        </thead>
        <tbody>
            @forelse($operators as $operator)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="font-bold">{{ $operator->name }}</td>
                    <td>{{ $operator->email }}</td>
                    <td class="text-center">
                        <span class="status-pill status-active">{{ ucfirst($operator->status ?? 'active') }}</span>
                    </td>
                    <td class="text-center">{{ $operator->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Belum ada data operator.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
