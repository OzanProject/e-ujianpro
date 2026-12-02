@extends('layouts.admin.app')

@section('title', 'Daftar Peserta Ujian')
@section('page_title', 'Koreksi: ' . $session->title)

@section('content')
@php
    $hasActiveFilters = request()->filled('search')
        || request()->filled('status')
        || request()->filled('essay_filter')
        || request('sort', 'latest') !== 'latest'
        || (int) request('limit', 20) !== 20;
@endphp
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-lg">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h6 class="font-weight-bold text-dark mb-0">Daftar Hasil Peserta</h6>
                    <small class="text-muted">
                        {{ $session->subject?->name ?? '-' }} &bull; {{ $session->examPackage?->name ?? 'Semua Paket' }}
                        &bull; <span class="badge badge-info px-2">KKM: {{ number_format($kkm, 0) }}</span>
                        @if($hasEssayInSession)
                            &bull; <span class="text-warning font-weight-bold">Mengandung Soal Esai</span>
                        @endif
                    </small>
                </div>
                <div class="card-tools d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <form action="{{ route($baseRoute . '.update_kkm', $session->id) }}" method="POST" class="form-inline">
                        @csrf
                        @method('PUT')
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold bg-light">Atur KKM</span>
                            </div>
                            <input type="number" name="kkm" min="0" max="100" class="form-control" style="width: 85px;"
                                value="{{ old('kkm', $session->kkm) }}"
                                placeholder="{{ $session->subject?->kkm ?? 75 }}"
                                title="Kosongkan untuk memakai KKM Mapel ({{ $session->subject?->kkm ?? 75 }})">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-info font-weight-bold">Simpan KKM</button>
                            </div>
                        </div>
                    </form>
                    <a href="{{ route($baseRoute . '.index') }}" class="btn btn-default btn-sm rounded-pill px-3">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route($baseRoute . '.show', $session->id) }}" method="GET" class="mb-3">
                    <div class="row align-items-end">
                        <div class="col-md-3 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Cari Peserta</label>
                            <input type="search" name="search" class="form-control form-control-sm" placeholder="Nama, NIS, atau kelas..." value="{{ $search ?? '' }}">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Status Ujian</label>
                            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Selesai</option>
                                <option value="in_progress" {{ ($status ?? '') === 'in_progress' ? 'selected' : '' }}>Berlangsung</option>
                            </select>
                        </div>
                        @if($hasEssayInSession)
                            <div class="col-md-2 mb-2">
                                <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Koreksi Esai</label>
                                <select name="essay_filter" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="">Semua</option>
                                    <option value="needs_grading" {{ ($essayFilter ?? '') === 'needs_grading' ? 'selected' : '' }}>Perlu Koreksi Esai</option>
                                    <option value="graded" {{ ($essayFilter ?? '') === 'graded' ? 'selected' : '' }}>Esai Sudah Dinilai</option>
                                </select>
                            </div>
                        @endif
                        <div class="col-md-2 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Urutkan</label>
                            <select name="sort" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Terbaru</option>
                                <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Nama (A-Z)</option>
                                <option value="highest" {{ $sort === 'highest' ? 'selected' : '' }}>Nilai Terbesar</option>
                                <option value="lowest" {{ $sort === 'lowest' ? 'selected' : '' }}>Nilai Terkecil</option>
                            </select>
                        </div>
                        <div class="col-md-{{ $hasEssayInSession ? '1' : '3' }} mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Limit</label>
                            <select name="limit" class="form-control form-control-sm" onchange="this.form.submit()">
                                @foreach([10, 20, 50, 100] as $optLimit)
                                    <option value="{{ $optLimit }}" {{ (int) $limit === $optLimit ? 'selected' : '' }}>{{ $optLimit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-search mr-1"></i> Filter</button>
                        </div>
                    </div>

                    @if($hasActiveFilters)
                        <div class="mt-1 d-flex justify-content-between align-items-center flex-wrap">
                            <small class="text-muted">Menemukan <strong>{{ $attempts->total() }}</strong> peserta.</small>
                            <a href="{{ route($baseRoute . '.show', $session->id) }}" class="btn btn-link btn-sm text-danger font-weight-bold p-0">
                                <i class="fas fa-times-circle mr-1"></i> Reset Filter
                            </a>
                        </div>
                    @endif
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 50px" class="text-center">#</th>
                                <th>Nama Peserta</th>
                                <th>Status Ujian</th>
                                <th>Skor (PG + Esai)</th>
                                @if($hasEssayInSession)
                                    <th>Status Esai</th>
                                @endif
                                <th>Update Terakhir</th>
                                <th style="width: 110px" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attempts as $attempt)
                                @php
                                    $rowEssayScore = (float) ($attempt->essay_score ?? 0);
                                    $rowObjectiveScore = max(0.0, (float) ($attempt->score ?? 0) - $rowEssayScore);
                                    $rowEssayAnswersCount = (int) ($attempt->essay_answers_count ?? 0);
                                @endphp
                                <tr>
                                    <td class="text-center align-middle">{{ $loop->iteration + $attempts->firstItem() - 1 }}</td>
                                    <td class="align-middle">
                                        <strong>{{ $attempt->student?->name ?? 'Siswa Terhapus' }}</strong>
                                        <br><small class="text-muted">{{ $attempt->student?->nis ?? '-' }} &bull; {{ $attempt->student?->kelas ?? '-' }}</small>
                                    </td>
                                    <td class="align-middle">
                                        @if($attempt->status === 'completed')
                                            <span class="badge badge-success">Selesai</span>
                                        @else
                                            <span class="badge badge-warning">Berlangsung</span>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        @php $isPassed = (float) $attempt->score >= $kkm; @endphp
                                        <span class="badge badge-primary px-2 py-1" style="font-size: 13px">{{ number_format((float) $attempt->score, 2) }}</span>
                                        <span class="badge {{ $isPassed ? 'badge-success' : 'badge-danger' }} ml-1">
                                            {{ $isPassed ? 'Tuntas' : 'Belum Tuntas' }}
                                        </span>
                                        <div class="text-xs text-muted mt-1">
                                            PG: <strong>{{ number_format($rowObjectiveScore, 2) }}</strong> &bull;
                                            Esai: <strong>{{ number_format($rowEssayScore, 2) }}</strong>
                                        </div>
                                    </td>
                                    @if($hasEssayInSession)
                                        <td class="align-middle">
                                            @if($rowEssayScore > 0)
                                                <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Sudah Dinilai</span>
                                            @elseif($rowEssayAnswersCount > 0)
                                                <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i> Perlu Koreksi</span>
                                            @else
                                                <span class="badge badge-secondary">Esai Kosong</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="align-middle">{{ $attempt->updated_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="align-middle text-center">
                                        <a href="{{ route($baseRoute . '.edit', $attempt->id) }}" class="btn btn-warning btn-sm font-weight-bold">
                                            <i class="fas fa-edit mr-1"></i> Koreksi
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $hasEssayInSession ? 7 : 6 }}" class="text-center py-4 text-muted">Belum ada peserta yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <small class="text-muted mb-2 mb-md-0">
                        @if($attempts->total() > 0)
                            Menampilkan {{ $attempts->firstItem() }} - {{ $attempts->lastItem() }} dari {{ $attempts->total() }} peserta
                        @else
                            Tidak ada data
                        @endif
                    </small>
                    <div>{{ $attempts->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
