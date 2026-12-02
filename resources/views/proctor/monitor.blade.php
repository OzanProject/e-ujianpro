@extends('layouts.admin.app')

@section('title', 'Monitoring Ujian')
@section('page_title', 'Monitoring Ujian')

@section('content')
@php
    $authUser = auth()->user();
    $backUrl = match ($authUser?->role) {
        'pengajar' => route('pengajar.monitoring.index'),
        'admin_lembaga', 'operator', 'super_admin' => route('admin.monitoring.index'),
        default => route('proctor.dashboard', ['subdomain' => request()->route('subdomain')]),
    };
@endphp

<div class="row mb-3">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary rounded-pill font-weight-bold">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
        </a>
        <button type="button" id="btnManualRefresh" class="btn btn-light border rounded-pill font-weight-bold shadow-sm">
            <i class="fas fa-sync-alt mr-1 text-primary"></i> Refresh Sekarang
        </button>
    </div>
</div>

<div class="row">
    <!-- Session Info Card -->
    <div class="col-12">
        <div class="card shadow-md border-0 mb-4 overflow-hidden" style="border-radius: 15px; background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); color: white;">
            <div class="card-body p-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center mb-2">
                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 45px; height: 45px; background: rgba(255,255,255,0.2) !important;">
                                <i class="fas fa-file-signature text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-weight-bold mb-1" style="font-size: 1.5rem; letter-spacing: -0.5px;">{{ $session->title }}</h3>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <span class="badge badge-light px-3 py-1" style="background: rgba(255,255,255,0.2); border: none; color: white;">
                                        <i class="fas fa-book-open mr-1"></i> {{ $session->subject?->name ?? '-' }}
                                    </span>
                                    <span class="badge badge-light px-3 py-1" style="background: rgba(255,255,255,0.16); border: none; color: white;">
                                        <i class="fas fa-layer-group mr-1"></i> {{ $session->examPackage?->name ?? 'Semua Paket' }}
                                    </span>
                                    <span class="badge badge-light px-3 py-1" style="background: rgba(255,255,255,0.16); border: none; color: white;">
                                        <i class="fas fa-users mr-1"></i> {{ $session->target_kelas ? 'Kelas ' . $session->target_kelas : 'Semua Kelas' }}
                                    </span>
                                    @if($session->start_time && $session->end_time)
                                        <span class="badge badge-light px-3 py-1" style="background: rgba(255,255,255,0.16); border: none; color: white;">
                                            <i class="far fa-clock mr-1"></i> {{ $session->start_time->format('d M Y H:i') }} - {{ $session->end_time->format('H:i') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-3 mt-md-0">
                        <div class="bg-white rounded-lg p-3 shadow-sm d-inline-block text-left" style="min-width: 180px; border-left: 4px solid #f6c23e;">
                            <span class="d-block text-xs font-weight-bold text-uppercase tracking-wider text-muted mb-1">Token Ujian Aktif</span>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="h2 font-weight-bold mb-0 text-primary" style="font-family: 'Courier New', Courier, monospace;">{{ $session->token ?? '---' }}</span>
                                <i class="fas fa-key text-gray-300 ml-3"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Live Summary Cards -->
<div class="row mb-4">
    <div class="col-6 col-md mb-2 mb-md-0">
        <div class="card border-0 shadow-sm rounded-lg h-100">
            <div class="card-body py-3 px-3">
                <div class="text-xs font-weight-bold text-uppercase text-muted">Total Peserta</div>
                <div class="h4 font-weight-bold text-dark mb-0 mt-1" id="statTotal">{{ $attempts->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md mb-2 mb-md-0">
        <div class="card border-0 shadow-sm rounded-lg h-100" style="border-left: 4px solid #10b981 !important;">
            <div class="card-body py-3 px-3">
                <div class="text-xs font-weight-bold text-uppercase text-success">Online</div>
                <div class="h4 font-weight-bold text-success mb-0 mt-1" id="statOnline">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md mb-2 mb-md-0">
        <div class="card border-0 shadow-sm rounded-lg h-100" style="border-left: 4px solid #f59e0b !important;">
            <div class="card-body py-3 px-3">
                <div class="text-xs font-weight-bold text-uppercase text-warning">Offline / Terputus</div>
                <div class="h4 font-weight-bold text-warning mb-0 mt-1" id="statOffline">0</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md mb-2 mb-md-0">
        <div class="card border-0 shadow-sm rounded-lg h-100" style="border-left: 4px solid #3b82f6 !important;">
            <div class="card-body py-3 px-3">
                <div class="text-xs font-weight-bold text-uppercase text-primary">Selesai</div>
                <div class="h4 font-weight-bold text-primary mb-0 mt-1" id="statCompleted">0</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md">
        <div class="card border-0 shadow-sm rounded-lg h-100" style="border-left: 4px solid #6b7280 !important;">
            <div class="card-body py-3 px-3">
                <div class="text-xs font-weight-bold text-uppercase text-secondary">Belum Mulai</div>
                <div class="h4 font-weight-bold text-secondary mb-0 mt-1" id="statNotStarted">0</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-lg border-0 rounded-lg">
            <div class="card-header bg-white border-bottom p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <h5 class="font-weight-bold text-gray-800 mb-0">
                        <i class="fas fa-users mr-2 text-indigo-500"></i> Status Peserta
                    </h5>
                    <span class="badge badge-light border px-3 py-2 rounded-pill" id="lastUpdated">
                        <i class="fas fa-sync-alt fa-spin mr-1"></i> Memuat data...
                    </span>
                </div>
                <div class="d-flex align-items-center mt-3 flex-wrap" style="gap: 10px;">
                    <div class="d-flex align-items-center">
                        <label class="mb-0 mr-2 text-sm font-weight-bold text-gray-600">Tampilkan:</label>
                        <select id="filterLimit" class="form-control form-control-sm" style="width: 85px;">
                            <option value="10">10</option>
                            <option value="20" selected>20</option>
                            <option value="50">50</option>
                            <option value="0">Semua</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="mb-0 mr-2 text-sm font-weight-bold text-gray-600">Status:</label>
                        <select id="filterStatus" class="form-control form-control-sm" style="width: 170px;">
                            <option value="all" selected>Semua Status</option>
                            <option value="online">Mengerjakan (Online)</option>
                            <option value="offline">Mengerjakan (Offline)</option>
                            <option value="completed">Selesai</option>
                            <option value="not_started">Belum Mulai</option>
                            <option value="cheated">Ada Pelanggaran</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="mb-0 mr-2 text-sm font-weight-bold text-gray-600">Ruangan:</label>
                        <select id="filterRoom" class="form-control form-control-sm" style="width: 150px;">
                            <option value="all" selected>Semua Ruangan</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="mb-0 mr-2 text-sm font-weight-bold text-gray-600">Urutkan:</label>
                        <select id="filterSort" class="form-control form-control-sm" style="width: 180px;">
                            <option value="latest" selected>Terbaru (Aktivitas)</option>
                            <option value="oldest">Terlama (Aktivitas)</option>
                            <option value="highest">Nilai Terbesar</option>
                            <option value="lowest">Nilai Terkecil</option>
                            <option value="name_asc">Nama A-Z</option>
                            <option value="name_desc">Nama Z-A</option>
                            <option value="start_asc">Waktu Mulai [▲]</option>
                            <option value="start_desc">Waktu Mulai [▼]</option>
                            <option value="cheat_desc">Pelanggaran [▲]</option>
                            <option value="cheat_asc">Pelanggaran [▼]</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="mb-0 mr-2 text-sm font-weight-bold text-gray-600">Cari:</label>
                        <div class="input-group input-group-sm" style="width: 220px;">
                            <input type="search" id="filterSearch" class="form-control rounded-left-pill border-right-0" placeholder="Nama, NIS, kelas...">
                            <div class="input-group-append">
                                <span class="input-group-text bg-white rounded-right-pill border-left-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                        </div>
                    </div>
                    <span id="totalCount" class="badge badge-secondary px-3 py-2 rounded-pill">
                        <i class="fas fa-user mr-1"></i> <span id="countText">{{ $attempts->count() }}</span> peserta
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="bg-gray-100 text-gray-600 text-uppercase text-xs font-weight-bold" style="user-select: none;">
                            <tr>
                                <th class="px-4 py-3 border-0 sort-header" data-sort-asc="name_asc" data-sort-desc="name_desc" style="cursor: pointer;">
                                    Nama Peserta <i class="fas fa-sort ml-1 text-muted" id="sort-icon-name"></i>
                                </th>
                                <th class="px-4 py-3 border-0 sort-header" data-sort-asc="start_asc" data-sort-desc="start_desc" style="cursor: pointer;">
                                    Waktu Mulai <i class="fas fa-sort ml-1 text-muted" id="sort-icon-start"></i>
                                </th>
                                <th class="px-4 py-3 border-0">Status</th>
                                <th class="px-4 py-3 border-0 sort-header" data-sort-asc="lowest" data-sort-desc="highest" style="cursor: pointer;">
                                    Nilai Sementara <i class="fas fa-sort ml-1 text-muted" id="sort-icon-score"></i>
                                </th>
                                <th class="px-4 py-3 border-0 sort-header" data-sort-asc="oldest" data-sort-desc="latest" style="cursor: pointer;">
                                    Aktivitas Terakhir <i class="fas fa-sort ml-1 text-muted" id="sort-icon-activity"></i>
                                </th>
                                <th class="px-4 py-3 border-0 text-center sort-header" data-sort-asc="cheat_asc" data-sort-desc="cheat_desc" style="cursor: pointer;">
                                    Pelanggaran <i class="fas fa-sort ml-1 text-muted" id="sort-icon-cheat"></i>
                                </th>
                                <th class="px-4 py-3 border-0 text-center" style="width: 160px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="monitorTableBody">
                            @foreach($attempts as $attempt)
                                <tr id="row-{{ $attempt->id }}">
                                    <td class="px-4 py-3 align-middle font-weight-bold">
                                        {{ $attempt->student?->name ?? 'Unknown' }}
                                        <br>
                                        <small class="text-muted font-weight-normal">
                                            {{ $attempt->student?->nis ?: ($attempt->student?->nisn ?: '-') }}
                                            @if($attempt->student?->examRoom?->name)
                                                &bull; {{ $attempt->student->examRoom->name }}
                                            @endif
                                        </small>
                                    </td>
                                    <td class="px-4 py-3 align-middle">{{ $attempt->start_time ? $attempt->start_time->format('H:i:s') : '-' }}</td>
                                    <td class="px-4 py-3 align-middle">
                                        @if($attempt->status === 'completed')
                                            <span class="badge badge-primary bg-blue-100 text-blue-800 px-3 py-1 rounded-pill">Selesai</span>
                                        @elseif($attempt->status === 'in_progress')
                                            <span class="badge badge-success bg-green-100 text-green-800 px-3 py-1 rounded-pill">Mengerjakan</span>
                                        @else
                                            <span class="badge badge-secondary px-3 py-1 rounded-pill">{{ $attempt->status }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-middle font-weight-bold">{{ is_numeric($attempt->score) ? number_format($attempt->score, 2) : ($attempt->score ?? '-') }}</td>
                                    <td class="px-4 py-3 align-middle text-sm text-gray-500">{{ $attempt->updated_at ? $attempt->updated_at->diffForHumans() : '-' }}</td>
                                    <td class="px-4 py-3 align-middle text-center">
                                        @php $cheats = (int) ($attempt->cheat_count ?? 0); @endphp
                                        @if($cheats === 0)
                                            <span class="badge badge-light border text-muted px-3 py-1 rounded-pill">0x</span>
                                        @elseif($cheats < 3)
                                            <span class="badge badge-warning text-white px-3 py-1 rounded-pill">{{ $cheats }}x</span>
                                        @else
                                            <span class="badge badge-danger px-3 py-1 rounded-pill">Diskualifikasi ({{ $cheats }}x)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-middle text-center">
                                        <div class="btn-group shadow-sm rounded-lg" role="group">
                                            <button type="button" onclick="resetLogin({{ $attempt->id }})" class="btn btn-warning btn-sm text-white" title="Reset Login"><i class="fas fa-undo"></i></button>
                                            <button type="button" onclick="stopExam({{ $attempt->id }})" class="btn btn-danger btn-sm" title="Hentikan Paksa" {{ $attempt->status === 'completed' ? 'disabled' : '' }}><i class="fas fa-stop-circle"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const monitorUrl = "{{ route('proctor.monitor.data', ['subdomain' => request()->route('subdomain'), 'session' => $session->id]) }}";
    const resetUrlTemplate = "{{ route('proctor.monitor.reset', ['subdomain' => request()->route('subdomain'), 'attempt' => '__ATTEMPT_ID__']) }}";
    const stopUrlTemplate = "{{ route('proctor.monitor.stop', ['subdomain' => request()->route('subdomain'), 'attempt' => '__ATTEMPT_ID__']) }}";

    let allData = [];
    let isFetching = false;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateSummaryStats() {
        let online = 0, offline = 0, completed = 0, notStarted = 0;

        allData.forEach(item => {
            if (item.status === 'completed') {
                completed++;
            } else if (item.status === 'in_progress') {
                if (item.is_online) online++;
                else offline++;
            } else if (item.status === 'Belum Mulai') {
                notStarted++;
            }
        });

        document.getElementById('statTotal').textContent = allData.length;
        document.getElementById('statOnline').textContent = online;
        document.getElementById('statOffline').textContent = offline;
        document.getElementById('statCompleted').textContent = completed;
        document.getElementById('statNotStarted').textContent = notStarted;
    }

    function syncRoomFilterOptions() {
        const roomSelect = document.getElementById('filterRoom');
        const previousValue = roomSelect.value;
        const rooms = Array.from(new Set(allData.map(item => item.room_name).filter(r => r && r !== '-'))).sort();

        const options = ['<option value="all">Semua Ruangan</option>'];
        rooms.forEach(room => {
            const escaped = escapeHtml(room);
            options.push(`<option value="${escaped}">${escaped}</option>`);
        });
        roomSelect.innerHTML = options.join('');

        if (previousValue === 'all' || rooms.includes(previousValue)) {
            roomSelect.value = previousValue;
        }
    }

    function applyFilterAndRender() {
        const limit = parseInt(document.getElementById('filterLimit').value, 10);
        const statusFilter = document.getElementById('filterStatus').value;
        const roomFilter = document.getElementById('filterRoom').value;
        const sort = document.getElementById('filterSort').value;
        const searchQuery = document.getElementById('filterSearch').value.toLowerCase().trim();

        let filtered = [...allData];

        if (statusFilter === 'online') {
            filtered = filtered.filter(item => item.status === 'in_progress' && item.is_online);
        } else if (statusFilter === 'offline') {
            filtered = filtered.filter(item => item.status === 'in_progress' && !item.is_online);
        } else if (statusFilter === 'completed') {
            filtered = filtered.filter(item => item.status === 'completed');
        } else if (statusFilter === 'not_started') {
            filtered = filtered.filter(item => item.status === 'Belum Mulai');
        } else if (statusFilter === 'cheated') {
            filtered = filtered.filter(item => (parseInt(item.cheat_count, 10) || 0) > 0);
        }

        if (roomFilter !== 'all') {
            filtered = filtered.filter(item => item.room_name === roomFilter);
        }

        if (searchQuery) {
            filtered = filtered.filter(item =>
                (item.student_name || '').toLowerCase().includes(searchQuery) ||
                (item.student_number || '').toLowerCase().includes(searchQuery) ||
                (item.kelas || '').toLowerCase().includes(searchQuery)
            );
        }

        document.querySelectorAll('.sort-header i').forEach(icon => {
            icon.className = 'fas fa-sort ml-1 text-muted';
        });

        const iconMap = {
            name_asc: ['sort-icon-name', 'fas fa-sort-up ml-1 text-primary'],
            name_desc: ['sort-icon-name', 'fas fa-sort-down ml-1 text-primary'],
            start_asc: ['sort-icon-start', 'fas fa-sort-up ml-1 text-primary'],
            start_desc: ['sort-icon-start', 'fas fa-sort-down ml-1 text-primary'],
            highest: ['sort-icon-score', 'fas fa-sort-down ml-1 text-primary'],
            lowest: ['sort-icon-score', 'fas fa-sort-up ml-1 text-primary'],
            latest: ['sort-icon-activity', 'fas fa-sort-down ml-1 text-primary'],
            oldest: ['sort-icon-activity', 'fas fa-sort-up ml-1 text-primary'],
            cheat_desc: ['sort-icon-cheat', 'fas fa-sort-down ml-1 text-primary'],
            cheat_asc: ['sort-icon-cheat', 'fas fa-sort-up ml-1 text-primary'],
        };
        if (iconMap[sort]) {
            const [iconId, iconCls] = iconMap[sort];
            const el = document.getElementById(iconId);
            if (el) el.className = iconCls;
        }

        filtered.sort((a, b) => {
            if (sort === 'highest') {
                const sA = a.score_num !== null && a.score_num !== undefined ? Number(a.score_num) : -1;
                const sB = b.score_num !== null && b.score_num !== undefined ? Number(b.score_num) : -1;
                return sB - sA;
            }
            if (sort === 'lowest') {
                const sA = a.score_num !== null && a.score_num !== undefined ? Number(a.score_num) : Number.MAX_SAFE_INTEGER;
                const sB = b.score_num !== null && b.score_num !== undefined ? Number(b.score_num) : Number.MAX_SAFE_INTEGER;
                return sA - sB;
            }
            if (sort === 'name_asc') return (a.student_name || '').localeCompare(b.student_name || '');
            if (sort === 'name_desc') return (b.student_name || '').localeCompare(a.student_name || '');
            if (sort === 'start_asc') return (a.start_time || '').localeCompare(b.start_time || '');
            if (sort === 'start_desc') return (b.start_time || '').localeCompare(a.start_time || '');
            if (sort === 'latest') return (b.updated_at_ts || 0) - (a.updated_at_ts || 0);
            if (sort === 'oldest') return (a.updated_at_ts || 0) - (b.updated_at_ts || 0);
            if (sort === 'cheat_desc') return (parseInt(b.cheat_count, 10) || 0) - (parseInt(a.cheat_count, 10) || 0);
            if (sort === 'cheat_asc') return (parseInt(a.cheat_count, 10) || 0) - (parseInt(b.cheat_count, 10) || 0);
            return 0;
        });

        const sliced = limit === 0 ? filtered : filtered.slice(0, limit);

        document.getElementById('countText').textContent = filtered.length === allData.length
            ? `${allData.length}`
            : `${filtered.length} / ${allData.length}`;

        const tbody = document.getElementById('monitorTableBody');
        if (sliced.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted">Tidak ada peserta yang sesuai dengan filter saat ini.</td></tr>';
            return;
        }

        const rowsHtml = sliced.map(item => {
            let statusBadge = '';
            if (item.status === 'completed') {
                statusBadge = '<span class="badge badge-primary bg-blue-100 text-blue-800 px-3 py-1 rounded-pill">Selesai</span>';
            } else if (item.status === 'in_progress') {
                statusBadge = item.is_online
                    ? '<span class="badge badge-success bg-green-100 text-green-800 px-3 py-1 rounded-pill">Mengerjakan (Online)</span>'
                    : '<span class="badge badge-warning bg-yellow-100 text-yellow-800 px-3 py-1 rounded-pill">Mengerjakan (Offline?)</span>';
            } else {
                statusBadge = `<span class="badge badge-secondary px-3 py-1 rounded-pill">${escapeHtml(item.status)}</span>`;
            }

            const cheats = parseInt(item.cheat_count, 10) || 0;
            let cheatBadge = '';
            if (cheats === 0) {
                cheatBadge = '<span class="badge badge-light border text-muted px-3 py-1 rounded-pill">0x</span>';
            } else if (cheats === 1) {
                cheatBadge = '<span class="badge badge-warning text-white px-3 py-1 rounded-pill">⚠️ 1x</span>';
            } else if (cheats === 2) {
                cheatBadge = '<span class="badge px-3 py-1 rounded-pill" style="background-color: #f6993f; color: white;">⚠️ 2x</span>';
            } else {
                cheatBadge = `<span class="badge badge-danger px-3 py-1 rounded-pill">⛔ Diskualifikasi (${cheats}x)</span>`;
            }

            let actionButtons = '<span class="text-muted text-xs"><i class="fas fa-minus"></i></span>';
            if (item.status !== 'Belum Mulai') {
                const attemptId = Number(item.id);
                const stopDisabled = item.status === 'completed' ? 'disabled' : '';
                actionButtons = `
                    <div class="btn-group shadow-sm rounded-lg">
                        <button type="button" onclick="resetLogin(${attemptId})" class="btn btn-warning btn-sm text-white" title="Reset Login"><i class="fas fa-undo"></i></button>
                        <button type="button" onclick="stopExam(${attemptId})" class="btn btn-danger btn-sm" title="Hentikan Paksa" ${stopDisabled}><i class="fas fa-stop-circle"></i></button>
                    </div>
                `;
            }

            const roomSuffix = item.room_name && item.room_name !== '-' ? ` &bull; ${escapeHtml(item.room_name)}` : '';
            const kelasSuffix = item.kelas && item.kelas !== '-' ? ` &bull; ${escapeHtml(item.kelas)}` : '';

            return `
                <tr class="border-bottom hover:bg-gray-50 transition">
                    <td class="px-4 py-3 align-middle font-weight-bold text-gray-700">
                        ${escapeHtml(item.student_name)}
                        <br>
                        <small class="text-muted font-weight-normal">${escapeHtml(item.student_number)}${kelasSuffix}${roomSuffix}</small>
                    </td>
                    <td class="px-4 py-3 align-middle">${escapeHtml(item.start_time)}</td>
                    <td class="px-4 py-3 align-middle">${statusBadge}</td>
                    <td class="px-4 py-3 align-middle font-weight-bold text-dark">${escapeHtml(item.score)}</td>
                    <td class="px-4 py-3 align-middle text-sm text-gray-500">${escapeHtml(item.last_activity)}</td>
                    <td class="px-4 py-3 align-middle text-center">${cheatBadge}</td>
                    <td class="px-4 py-3 align-middle text-center">${actionButtons}</td>
                </tr>
            `;
        });

        tbody.innerHTML = rowsHtml.join('');
    }

    function loadData(force = false) {
        if (isFetching || (!force && document.hidden)) {
            return;
        }
        isFetching = true;

        fetch(monitorUrl, { headers: { 'Accept': 'application/json' } })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                allData = Array.isArray(data) ? data : [];
                updateSummaryStats();
                syncRoomFilterOptions();
                applyFilterAndRender();
                document.getElementById('lastUpdated').innerHTML =
                    '<i class="fas fa-check-circle text-success mr-1"></i> Updated ' + new Date().toLocaleTimeString();
            })
            .catch(error => {
                console.error('Error fetching monitor data:', error);
                document.getElementById('lastUpdated').innerHTML =
                    '<i class="fas fa-exclamation-triangle text-danger mr-1"></i> Gagal sinkron (' + escapeHtml(error.message) + ')';
            })
            .finally(() => {
                isFetching = false;
            });
    }

    document.addEventListener('DOMContentLoaded', function() {
        loadData(true);
    });

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            loadData(true);
        }
    });

    document.getElementById('btnManualRefresh').addEventListener('click', () => loadData(true));
    document.getElementById('filterLimit').addEventListener('change', applyFilterAndRender);
    document.getElementById('filterStatus').addEventListener('change', applyFilterAndRender);
    document.getElementById('filterRoom').addEventListener('change', applyFilterAndRender);
    document.getElementById('filterSort').addEventListener('change', applyFilterAndRender);
    document.getElementById('filterSearch').addEventListener('input', applyFilterAndRender);

    document.querySelectorAll('.sort-header').forEach(header => {
        header.addEventListener('click', function() {
            const ascSort = this.getAttribute('data-sort-asc');
            const descSort = this.getAttribute('data-sort-desc');
            const sortSelect = document.getElementById('filterSort');
            sortSelect.value = sortSelect.value === ascSort ? descSort : ascSort;
            applyFilterAndRender();
        });
    });

    setInterval(() => loadData(false), 5000);

    function postMonitorAction(url, confirmMessage) {
        if (!confirm(confirmMessage)) return;

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(async response => {
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(payload.message || ('Gagal memproses aksi (HTTP ' + response.status + ')'));
            }
            return payload;
        })
        .then(data => {
            alert(data.message || 'Berhasil.');
            loadData(true);
        })
        .catch(error => {
            alert(error.message || 'Terjadi kesalahan saat memproses permintaan.');
        });
    }

    function resetLogin(id) {
        const url = resetUrlTemplate.replace('__ATTEMPT_ID__', encodeURIComponent(id));
        postMonitorAction(url, 'Apakah Anda yakin ingin me-reset login siswa ini? Status akan dikembalikan ke "Mengerjakan".');
    }

    function stopExam(id) {
        const url = stopUrlTemplate.replace('__ATTEMPT_ID__', encodeURIComponent(id));
        postMonitorAction(url, 'PERINGATAN: Apakah Anda yakin ingin menghentikan paksa ujian siswa ini? Siswa akan dianggap SELESAI.');
    }
</script>
@endpush
