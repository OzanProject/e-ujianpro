@extends('layouts.admin.app')

@section('title', 'Jadwal Ujian')
@section('page_title', 'Jadwal Ujian')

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
        || request('sort', 'start_asc') !== 'start_asc'
        || (int) request('per_page', 10) !== 10;
@endphp
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="background-color: #d1fae5; color: #065f46;">
                <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-2"></i> Terdapat kesalahan:</div>
                <ul class="mb-0 pl-3 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-lg">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div class="mb-2 mb-md-0">
                    <h5 class="font-weight-bold text-dark mb-1">Daftar Jadwal Ujian</h5>
                    <p class="text-muted text-sm mb-0">Kelola sesi ujian, waktu pelaksanaan, filter per mapel, dan token akses siswa.</p>
                </div>
                <div>
                    <a href="{{ route($baseRoute . '.create') }}" class="btn btn-primary shadow-sm rounded-pill px-4 font-weight-bold">
                        <i class="fas fa-plus mr-2"></i> Buat Jadwal Baru
                    </a>
                </div>
            </div>

            <div class="card-body bg-light p-3 p-md-4 border-bottom">
                <form action="{{ route($baseRoute . '.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Cari Jadwal / Token</label>
                            <div class="input-group shadow-sm rounded-lg bg-white">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-0 text-muted"><i class="fas fa-search"></i></span>
                                </div>
                                <input type="search" name="search" value="{{ request('search') }}" class="form-control border-0 bg-white shadow-none" placeholder="Judul, token, atau mapel...">
                            </div>
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Filter Mapel</label>
                            <select name="subject_id" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark" onchange="this.form.submit()">
                                <option value="">-- Semua Mapel --</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" {{ (string) request('subject_id') === (string) $subject->id ? 'selected' : '' }}>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Kelas</label>
                            <select name="target_kelas" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark" onchange="this.form.submit()">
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
                            <select name="status" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Non-Aktif</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Urutkan &amp; Tampilkan</label>
                            <div class="d-flex">
                                <select name="sort" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark mr-2" onchange="this.form.submit()">
                                    <option value="start_asc" {{ $sort === 'start_asc' ? 'selected' : '' }}>Mulai Terawal</option>
                                    <option value="start_desc" {{ $sort === 'start_desc' ? 'selected' : '' }}>Mulai Terbaru</option>
                                    <option value="subject_asc" {{ $sort === 'subject_asc' ? 'selected' : '' }}>Mapel (A - Z)</option>
                                    <option value="subject_desc" {{ $sort === 'subject_desc' ? 'selected' : '' }}>Mapel (Z - A)</option>
                                    <option value="title_asc" {{ $sort === 'title_asc' ? 'selected' : '' }}>Judul (A - Z)</option>
                                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Terbaru Dibuat</option>
                                </select>
                                <select name="per_page" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark mr-2" style="max-width: 95px;" onchange="this.form.submit()">
                                    @foreach([10, 20, 50, 100] as $limit)
                                        <option value="{{ $limit }}" {{ (int) $perPage === $limit ? 'selected' : '' }}>{{ $limit }} Data</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-dark rounded-lg shadow-sm font-weight-bold px-3" title="Terapkan Filter">
                                    <i class="fas fa-filter"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    @if($hasActiveFilters)
                        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap">
                            <small class="text-muted">Menemukan <strong>{{ $examSessions->total() }}</strong> jadwal ujian.</small>
                            <a href="{{ route($baseRoute . '.index') }}" class="btn btn-link btn-sm text-danger font-weight-bold p-0">
                                <i class="fas fa-times-circle mr-1"></i> Reset Filter &amp; Urutan
                            </a>
                        </div>
                    @endif
                </form>
            </div>

            <div class="card-body p-0">
                <form id="bulkActionForm" action="{{ route($baseRoute . '.bulk_regenerate_token') }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-4 py-3" style="width: 40px;">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="check-all">
                                            <label class="custom-control-label" for="check-all"></label>
                                        </div>
                                    </th>
                                    <th class="text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Judul &amp; Deskripsi</th>
                                    <th class="text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Mapel &amp; Paket</th>
                                    <th class="text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Waktu Pelaksanaan</th>
                                    <th class="text-center text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Token</th>
                                    <th class="text-center text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Status</th>
                                    <th class="text-center text-uppercase text-secondary text-xs font-weight-bolder opacity-7 px-4 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($examSessions as $session)
                                    <tr class="border-bottom">
                                        <td class="px-4 py-3">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" name="ids[]" value="{{ $session->id }}" class="custom-control-input item-check" id="check-{{ $session->id }}">
                                                <label class="custom-control-label" for="check-{{ $session->id }}"></label>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex flex-column justify-content-center">
                                                <h6 class="mb-0 text-sm font-weight-bold text-dark">
                                                    {{ $session->title }}
                                                    @if(($session->attempts_count ?? 0) > 0)
                                                        <span class="badge badge-light border text-secondary ml-1">{{ $session->attempts_count }} Peserta</span>
                                                    @endif
                                                </h6>
                                                <p class="text-xs text-secondary mb-0 mt-1">
                                                    {{ Str::limit($session->description, 50) ?: 'Tidak ada deskripsi' }}
                                                </p>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex flex-column">
                                                <span class="text-xs font-weight-bold text-dark mb-1">
                                                    <i class="fas fa-book text-primary mr-1"></i> {{ $session->subject->name ?? '-' }}
                                                </span>
                                                <span class="text-xs text-secondary mb-1">
                                                    <i class="fas fa-layer-group text-info mr-1"></i> {{ optional($session->examPackage)->name ?? 'Semua Paket' }}
                                                </span>
                                                <span class="text-xs text-secondary">
                                                    <i class="fas fa-users text-warning mr-1"></i>
                                                    @if($session->target_kelas)
                                                        <span class="badge badge-warning text-dark border">Target: Kelas {{ $session->target_kelas }}</span>
                                                    @else
                                                        Target: Semua Kelas
                                                    @endif
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex flex-column text-sm">
                                                <span class="text-dark font-weight-bold mb-1">
                                                    @if($session->start_time)
                                                        @tgl($session->start_time)
                                                    @else
                                                        -
                                                    @endif
                                                </span>
                                                <span class="text-muted text-xs">
                                                    {{ $session->start_time?->format('H:i') ?? '-' }} - {{ $session->end_time?->format('H:i') ?? '-' }}
                                                    <span class="ml-1 badge badge-light border">{{ $session->duration }} Menit</span>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="bg-light rounded py-1 px-2 border d-inline-flex align-items-center justify-content-center">
                                                <span class="font-weight-bolder text-dark text-sm mr-2" style="letter-spacing: 2px;">{{ $session->token ?? '---' }}</span>
                                                <button type="button" class="btn btn-link text-primary p-0 m-0" title="Refresh Token"
                                                    data-url="{{ route($baseRoute . '.regenerate_token', $session->id) }}"
                                                    onclick="submitSingleAction(this, 'singleRefreshForm', 'Apakah Anda yakin ingin me-refresh token untuk jadwal ini?')">
                                                    <i class="fas fa-sync-alt fa-xs"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($session->is_active)
                                                <span class="badge badge-sm bg-gradient-success text-white px-3 py-2 rounded-pill shadow-sm">Aktif</span>
                                            @else
                                                <span class="badge badge-sm bg-secondary text-white px-3 py-2 rounded-pill">Non-Aktif</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="d-flex justify-content-center">
                                                <a href="{{ route('proctor.monitor.show', ['subdomain' => request()->route('subdomain') ?? ($globalInstitution->subdomain ?? 'portal'), 'session' => $session->id]) }}" class="btn btn-sm btn-outline-primary rounded-circle mr-2 shadow-sm" title="Monitor Ujian" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-desktop text-xs"></i>
                                                </a>
                                                <a href="{{ route($baseRoute . '.edit', $session->id) }}" class="btn btn-sm btn-outline-info rounded-circle mr-2" title="Edit Jadwal" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-pencil-alt text-xs"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-success rounded-circle mr-2" title="Copy / Duplikat Jadwal" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;"
                                                    data-url="{{ route($baseRoute . '.duplicate', $session->id) }}"
                                                    onclick="submitSingleAction(this, 'singleDuplicateForm', 'Apakah Anda yakin ingin menyalin/menduplikat jadwal ujian ini?')">
                                                    <i class="far fa-copy text-xs"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" title="{{ ($session->attempts_count ?? 0) > 0 ? 'Tidak dapat dihapus karena sudah ada peserta' : 'Hapus' }}" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;"
                                                    {{ ($session->attempts_count ?? 0) > 0 ? 'disabled' : '' }}
                                                    data-url="{{ route($baseRoute . '.destroy', $session->id) }}"
                                                    onclick="submitSingleAction(this, 'singleDeleteForm', 'Apakah Anda yakin ingin menghapus jadwal ujian ini?')">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center justify-content-center">
                                                <div class="bg-gray-100 rounded-circle p-4 mb-3">
                                                    <i class="fas fa-calendar-times text-gray-400 fa-3x"></i>
                                                </div>
                                                <h6 class="text-muted font-weight-bold">Belum ada Jadwal Ujian</h6>
                                                <p class="text-sm text-gray-500">Mulai dengan membuat sesi ujian baru atau ubah filter pencarian.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer bg-white py-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-center">
                        <div class="d-flex align-items-center mb-2 mb-md-0">
                            <button type="submit" class="btn btn-outline-primary rounded-pill px-4 font-weight-bold shadow-sm mr-3" id="btn-bulk-refresh" disabled onclick="return confirm('Apakah Anda yakin ingin me-refresh token untuk jadwal yang dipilih?')">
                                <i class="fas fa-sync-alt mr-2"></i> Refresh Token Terpilih
                            </button>
                            <small class="text-muted">
                                @if($examSessions->total() > 0)
                                    Menampilkan {{ $examSessions->firstItem() }} - {{ $examSessions->lastItem() }} dari {{ $examSessions->total() }} jadwal
                                @else
                                    Tidak ada jadwal
                                @endif
                            </small>
                        </div>
                        <div>
                            {{ $examSessions->links() }}
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Hidden forms for single actions --}}
<form id="singleRefreshForm" method="POST" style="display:none;">@csrf</form>
<form id="singleDeleteForm" method="POST" style="display:none;">@csrf @method('DELETE')</form>
<form id="singleDuplicateForm" method="POST" style="display:none;">@csrf</form>

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const $checkAll = $('#check-all');
        const $itemChecks = $('.item-check');
        const $btnBulkRefresh = $('#btn-bulk-refresh');

        $checkAll.on('change', function() {
            $itemChecks.prop('checked', this.checked);
            toggleBulkButton();
        });

        $itemChecks.on('change', function() {
            $checkAll.prop('checked', $itemChecks.length > 0 && $itemChecks.length === $('.item-check:checked').length);
            toggleBulkButton();
        });

        function toggleBulkButton() {
            $btnBulkRefresh.prop('disabled', $('.item-check:checked').length === 0);
        }
    });

    function submitSingleAction(button, formId, confirmMessage) {
        if (confirm(confirmMessage)) {
            const form = document.getElementById(formId);
            form.action = button.getAttribute('data-url');
            form.submit();
        }
    }
</script>
@endpush
