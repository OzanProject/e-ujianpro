@extends('layouts.admin.app')

@section('title', 'Koreksi Ujian')
@section('page_title', 'Daftar Sesi Ujian (Untuk Koreksi)')

@section('content')
@php
    $hasActiveFilters = request()->filled('search')
        || request()->filled('subject_id')
        || request('sort', 'az') !== 'az'
        || (int) request('limit', 10) !== 10;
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

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                <ul class="mb-0 pl-3 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-lg">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="font-weight-bold text-dark mb-0"><i class="fas fa-check-double text-primary mr-2"></i> Pilih Sesi Ujian untuk Dikoreksi</h6>
            </div>
            <div class="card-body">
                <form action="{{ route($baseRoute . '.index') }}" method="GET" class="mb-3">
                    <div class="row align-items-end">
                        <div class="col-md-3 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Cari Sesi / Mapel</label>
                            <input type="search" name="search" class="form-control" placeholder="Judul ujian, mapel, kelas..." value="{{ $search }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Filter Mapel</label>
                            <select name="subject_id" class="form-control" onchange="this.form.submit()">
                                <option value="">-- Semua Mata Pelajaran --</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" {{ (string) $subjectId === (string) $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Urutkan</label>
                            <select name="sort" class="form-control" onchange="this.form.submit()">
                                <option value="az" {{ $sort === 'az' ? 'selected' : '' }}>Mapel (A-Z)</option>
                                <option value="za" {{ $sort === 'za' ? 'selected' : '' }}>Mapel (Z-A)</option>
                                <option value="end_desc" {{ $sort === 'end_desc' ? 'selected' : '' }}>Waktu Selesai Terbaru</option>
                                <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Terbaru Dibuat</option>
                                <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Terlama Dibuat</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Tampilkan</label>
                            <select name="limit" class="form-control" onchange="this.form.submit()">
                                @foreach([10, 20, 50, 100] as $optLimit)
                                    <option value="{{ $optLimit }}" {{ (int) $limit === $optLimit ? 'selected' : '' }}>{{ $optLimit }} Data</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i> Filter</button>
                        </div>
                    </div>

                    @if($hasActiveFilters)
                        <div class="mt-2 d-flex justify-content-between align-items-center flex-wrap">
                            <small class="text-muted">Menemukan <strong>{{ $sessions->total() }}</strong> sesi ujian.</small>
                            <a href="{{ route($baseRoute . '.index') }}" class="btn btn-link btn-sm text-danger font-weight-bold p-0">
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
                                <th>Judul Ujian</th>
                                <th>Mata Pelajaran</th>
                                <th>Waktu Selesai</th>
                                <th>Jumlah Peserta</th>
                                <th style="width: 110px" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sessions as $session)
                                <tr>
                                    <td class="text-center align-middle">{{ $loop->iteration + $sessions->firstItem() - 1 }}</td>
                                    <td class="align-middle font-weight-bold">
                                        {{ $session->title }}
                                        @if($session->examPackage?->name)
                                            <br><small class="text-muted font-weight-normal">{{ $session->examPackage->name }}</small>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        {{ $session->subject?->name ?? '-' }}
                                        <br><small class="text-muted">Kelas: {{ $session->target_kelas ? 'Kelas ' . $session->target_kelas : 'Semua' }} &bull; KKM: <strong>{{ number_format($session->getEffectiveKkm(), 0) }}</strong></small>
                                    </td>
                                    <td class="align-middle">{{ $session->end_time?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="align-middle">
                                        <span class="badge badge-info">{{ $session->attempts_count }} Peserta</span>
                                        @if(($session->completed_attempts_count ?? 0) > 0)
                                            <span class="badge badge-success ml-1">{{ $session->completed_attempts_count }} Selesai</span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        <a href="{{ route($baseRoute . '.show', $session->id) }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye mr-1"></i> Koreksi
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Belum ada sesi ujian yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <small class="text-muted mb-2 mb-md-0">
                        @if($sessions->total() > 0)
                            Menampilkan {{ $sessions->firstItem() }} - {{ $sessions->lastItem() }} dari {{ $sessions->total() }} sesi
                        @else
                            Tidak ada data
                        @endif
                    </small>
                    <div>{{ $sessions->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
