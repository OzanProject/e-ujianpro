@extends('layouts.admin.app')

@section('title', 'Daftar Monitoring Ujian')
@section('page_title', 'Daftar Monitoring Ujian')

@section('content')
@php
    $romanClasses = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII', 13 => 'XIII',
    ];
    $hasActiveFilters = request()->filled('search')
        || request()->filled('subject_id')
        || request()->filled('target_kelas')
        || request()->filled('status')
        || request('sort', 'default') !== 'default'
        || (int) request('per_page', 10) !== 10;
@endphp
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-lg">
            <div class="card-header bg-gradient-to-r from-blue-600 to-indigo-700 py-4 px-4 border-bottom-0 d-flex justify-content-between align-items-center text-white rounded-t-lg" style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);">
                <div>
                    <h5 class="font-weight-bold mb-1"><i class="fas fa-desktop mr-2 text-warning"></i> Monitoring Seluruh Ujian</h5>
                    <p class="text-xs mb-0 opacity-75">Pantau jalannya ujian, peserta aktif, dan pelanggaran siswa secara real-time.</p>
                </div>
            </div>

            <div class="card-body p-0">
                <!-- Filter Section -->
                <div class="bg-light p-3 p-md-4 border-bottom">
                    <form action="{{ route($baseRoute . '.index') }}" method="GET">
                        <div class="row align-items-end">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Cari Sesi / Token</label>
                                <div class="input-group shadow-sm rounded bg-white">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                                    </div>
                                    <input type="search" name="search" class="form-control border-0 bg-white shadow-none" placeholder="Judul, token, atau mapel..." value="{{ request('search') }}">
                                </div>
                            </div>

                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Filter Mapel</label>
                                <select name="subject_id" class="form-control shadow-sm border-0 font-weight-bold text-dark" onchange="this.form.submit()">
                                    <option value="">Semua Mapel</option>
                                    @foreach($subjects as $subject)
                                        <option value="{{ $subject->id }}" {{ (string) request('subject_id') === (string) $subject->id ? 'selected' : '' }}>
                                            {{ $subject->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Kelas</label>
                                <select name="target_kelas" class="form-control shadow-sm border-0 font-weight-bold text-dark" onchange="this.form.submit()">
                                    <option value="">Semua Kelas</option>
                                    @foreach($romanClasses as $num => $roman)
                                        <option value="{{ $num }}" {{ (string) request('target_kelas') === (string) $num ? 'selected' : '' }}>
                                            Kelas {{ $num }} / {{ $roman }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Status</label>
                                <select name="status" class="form-control shadow-sm border-0 font-weight-bold text-dark" onchange="this.form.submit()">
                                    <option value="">Semua Status</option>
                                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Sedang Berjalan</option>
                                    <option value="upcoming" {{ request('status') === 'upcoming' ? 'selected' : '' }}>Belum Mulai</option>
                                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Non-Aktif</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Urutkan &amp; Tampilkan</label>
                                <div class="d-flex">
                                    <select name="sort" class="form-control shadow-sm border-0 font-weight-bold text-dark mr-2" onchange="this.form.submit()">
                                        <option value="default" {{ $sort === 'default' ? 'selected' : '' }}>Prioritas (Berjalan Dulu)</option>
                                        <option value="subject_asc" {{ $sort === 'subject_asc' ? 'selected' : '' }}>Mapel (A - Z)</option>
                                        <option value="subject_desc" {{ $sort === 'subject_desc' ? 'selected' : '' }}>Mapel (Z - A)</option>
                                        <option value="start_asc" {{ $sort === 'start_asc' ? 'selected' : '' }}>Mulai Terawal</option>
                                        <option value="start_desc" {{ $sort === 'start_desc' ? 'selected' : '' }}>Mulai Terbaru</option>
                                        <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Terbaru Dibuat</option>
                                        <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Terlama Dibuat</option>
                                    </select>
                                    <select name="per_page" class="form-control shadow-sm border-0 font-weight-bold text-dark mr-2" style="max-width: 95px;" onchange="this.form.submit()">
                                        @foreach([10, 20, 50, 100] as $limit)
                                            <option value="{{ $limit }}" {{ (int) $perPage === $limit ? 'selected' : '' }}>{{ $limit }} Data</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-dark shadow-sm font-weight-bold rounded px-3" title="Terapkan Filter">
                                        <i class="fas fa-filter"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        @if($hasActiveFilters)
                            <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap">
                                <small class="text-muted">Menemukan <strong>{{ $sessions->total() }}</strong> sesi ujian.</small>
                                <a href="{{ route($baseRoute . '.index') }}" class="btn btn-link btn-sm text-danger font-weight-bold p-0">
                                    <i class="fas fa-times-circle mr-1"></i> Reset Filter &amp; Urutan
                                </a>
                            </div>
                        @endif
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Sesi Ujian</th>
                                <th class="text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Mata Pelajaran &amp; Paket</th>
                                <th class="text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Waktu Pelaksanaan</th>
                                <th class="text-center text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Peserta</th>
                                <th class="text-center text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Status Sesi</th>
                                <th class="text-center text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sessions as $session)
                                @php
                                    $now = now();
                                    $statusColor = 'secondary';
                                    $statusText = 'Non-Aktif';
                                    $statusIcon = 'fa-pause-circle';

                                    if ($session->is_active) {
                                        if ($session->start_time && $session->end_time && $now >= $session->start_time && $now <= $session->end_time) {
                                            $statusColor = 'success';
                                            $statusText = 'Sedang Berjalan';
                                            $statusIcon = 'fa-spinner fa-spin';
                                        } elseif ($session->start_time && $now < $session->start_time) {
                                            $statusColor = 'info';
                                            $statusText = 'Belum Mulai';
                                            $statusIcon = 'fa-clock';
                                        } else {
                                            $statusColor = 'dark';
                                            $statusText = 'Selesai';
                                            $statusIcon = 'fa-check-circle';
                                        }
                                    }

                                    $monitorSubdomain = $session->subject?->creator?->institution?->subdomain
                                        ?? request()->route('subdomain')
                                        ?? (in_array($globalInstitution->subdomain ?? null, ['admin', 'portal', ''], true) ? null : ($globalInstitution->subdomain ?? null));
                                @endphp
                                <tr class="border-bottom">
                                    <td class="px-4 py-3">
                                        <div class="d-flex flex-column">
                                            <div class="d-flex align-items-center flex-wrap">
                                                <h6 class="mb-0 text-sm font-weight-bold text-dark">{{ $session->title }}</h6>
                                                @if($session->target_kelas)
                                                    <span class="badge badge-info bg-blue-100 text-blue-800 border border-blue-200 px-2 py-1 ml-2 text-xs rounded" style="font-size: 0.65rem;">
                                                        Kelas {{ $session->target_kelas }}
                                                    </span>
                                                @else
                                                    <span class="badge badge-secondary bg-gray-100 text-gray-700 border border-gray-200 px-2 py-1 ml-2 text-xs rounded" style="font-size: 0.65rem;">
                                                        Semua Kelas
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-xs text-muted mt-1 font-weight-bold">
                                                <i class="fas fa-key text-xs mr-1"></i> Token: {{ $session->token ?? '---' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-blue-50 text-blue-600 rounded p-2 mr-3" style="width: 35px; height: 35px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-book"></i>
                                            </div>
                                            <div>
                                                <span class="text-sm font-weight-bold d-block text-dark">{{ $session->subject->name ?? '-' }}</span>
                                                <span class="text-xs text-secondary">{{ $session->examPackage->name ?? 'Semua Paket' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex flex-column text-sm">
                                            <span class="text-dark font-weight-bold mb-1">
                                                {{ $session->start_time?->format('d M Y') ?? '-' }}
                                            </span>
                                            <span class="text-muted text-xs">
                                                {{ $session->start_time?->format('H:i') ?? '-' }} - {{ $session->end_time?->format('H:i') ?? '-' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="text-xs">
                                            <span class="badge badge-light border px-2 py-1 text-dark font-weight-bold">
                                                {{ $session->attempts_count ?? 0 }} Total
                                            </span>
                                            @if(($session->active_attempts_count ?? 0) > 0)
                                                <span class="badge badge-success px-2 py-1 ml-1">{{ $session->active_attempts_count }} Aktif</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="badge badge-{{ $statusColor }} px-3 py-2 rounded-pill shadow-sm" style="font-size: 0.7rem;">
                                            <i class="fas {{ $statusIcon }} mr-1 text-xs"></i> {{ $statusText }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($monitorSubdomain)
                                            <a href="{{ route('proctor.monitor.show', ['subdomain' => $monitorSubdomain, 'session' => $session->id]) }}"
                                               class="btn btn-primary btn-sm px-4 rounded-pill font-weight-bold shadow-sm">
                                                <i class="fas fa-desktop mr-2"></i> Monitor
                                            </a>
                                        @else
                                            <span class="badge badge-light border text-muted px-3 py-2" title="Subdomain lembaga belum tersedia">Subdomain N/A</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center">
                                            <div class="bg-light rounded-circle p-4 mb-3">
                                                <i class="fas fa-calendar-times text-muted fa-3x"></i>
                                            </div>
                                            <h6 class="text-muted font-weight-bold">Belum ada Jadwal Ujian</h6>
                                            <p class="text-xs text-gray-400">Silakan buat jadwal ujian terlebih dahulu atau ubah filter pencarian.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-white py-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-center">
                <small class="text-muted mb-2 mb-md-0">
                    @if($sessions->total() > 0)
                        Menampilkan {{ $sessions->firstItem() }} - {{ $sessions->lastItem() }} dari {{ $sessions->total() }} sesi ujian
                    @else
                        Tidak ada sesi ujian
                    @endif
                </small>
                <div>
                    {{ $sessions->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
