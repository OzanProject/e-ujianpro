@extends('layouts.admin.app')

@section('title', 'Kelompok Peserta (Rombel)')
@section('page_title', 'Data Kelompok Peserta')

@push('styles')
<style>
    @media print {
        .no-print,
        .main-sidebar,
        .main-header,
        .main-footer {
            display: none !important;
        }
        .content-wrapper {
            margin-left: 0 !important;
        }
        .report-col {
            flex: 0 0 100% !important;
            max-width: 100% !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="row">
    @if($unsyncedStudentsCount > 0 || $studentsMissingKelasCount > 0)
        <div class="col-12 mb-3 no-print">
            <div class="alert alert-warning shadow-sm border-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-0">
                <div class="mb-2 mb-md-0 pr-md-3">
                    <h6 class="font-weight-bold mb-1">
                        <i class="fas fa-sync-alt mr-1"></i> Ditemukan Data Kelas Belum Sinkron dengan Kelompok
                    </h6>
                    <p class="mb-0 small">
                        @if($unsyncedStudentsCount > 0)
                            Ada <strong>{{ $unsyncedStudentsCount }} peserta</strong> di menu
                            <a href="{{ route('admin.student.index') }}" class="font-weight-bold text-dark text-underline">Data Peserta</a>
                            yang sudah memiliki kolom Kelas
                            @if($unsyncedClasses->isNotEmpty())
                                (<strong>{{ $unsyncedClasses->take(8)->implode(', ') }}</strong>@if($unsyncedClasses->count() > 8), dan {{ $unsyncedClasses->count() - 8 }} lainnya @endif)
                            @endif
                            tetapi belum tertaut ke Kelompok (Rombel).
                        @endif
                        @if($studentsMissingKelasCount > 0)
                            Ada <strong>{{ $studentsMissingKelasCount }} peserta</strong> yang sudah masuk Kelompok tetapi kolom Kelas-nya masih kosong.
                        @endif
                    </p>
                </div>
                <form action="{{ route('admin.student_group.sync') }}" method="POST" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-dark btn-sm font-weight-bold shadow-sm">
                        <i class="fas fa-magic mr-1"></i> Sinkronkan Otomatis Sekarang
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Summary Info Boxes -->
    <div class="col-6 col-md-3">
        <div class="info-box shadow-sm mb-3">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-layer-group"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Kelompok</span>
                <span class="info-box-number">{{ $summary['total_groups'] }} <small>Kelas</small></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="info-box shadow-sm mb-3">
            <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-mars"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Laki-laki (L)</span>
                <span class="info-box-number">{{ $summary['total_male'] }} <small>Siswa</small></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="info-box shadow-sm mb-3">
            <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-venus"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Perempuan (P)</span>
                <span class="info-box-number">{{ $summary['total_female'] }} <small>Siswi</small></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="info-box shadow-sm mb-3">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Peserta</span>
                <span class="info-box-number">{{ $summary['total_students'] }} <small>Siswa</small></span>
                @if($unassignedStudentsCount > 0)
                    <small class="text-warning font-weight-bold">+ {{ $unassignedStudentsCount }} belum punya kelas</small>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4 no-print">
        <div class="card card-primary card-outline shadow-sm">
            <div class="card-header">
                <h3 class="card-title">Tambah Kelompok Baru</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.student_group.store') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Nama Kelompok (Kelas)</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name') }}"
                               class="form-control @error('name') is-invalid @enderror"
                               placeholder="Contoh: VII-A atau XII IPA 1"
                               required>
                        @error('name')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                        <small class="form-text text-muted">
                            Jika ada peserta dengan nama kelas yang sama dan belum memiliki kelompok, mereka akan otomatis ditautkan.
                        </small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-plus mr-1"></i> Tambah
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8 report-col">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title mb-0">Rekap Kelompok Peserta</h3>
                <div class="ml-auto d-flex align-items-center no-print">
                    <a href="{{ route('admin.student_group.export_pdf') }}"
                       target="_blank"
                       class="btn btn-danger btn-xs mr-2 btn-print-with-date"
                       title="Export PDF ukuran F4 (1 Halaman)">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF (F4)
                    </a>
                    <form action="{{ route('admin.student_group.sync') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-xs" title="Tarik daftar kelas yang sudah ada di Data Peserta">
                            <i class="fas fa-sync-alt mr-1"></i> Sinkronkan dari Data Peserta
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                @if(session('success'))
                    <div class="alert alert-success m-3 mb-2 no-print">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info m-3 mb-2 no-print">
                        <i class="fas fa-info-circle mr-1"></i> {{ session('info') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger m-3 mb-2 no-print">
                        <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 45px">#</th>
                                <th>Nama Kelompok (Kelas)</th>
                                <th class="text-center" style="width: 85px">L</th>
                                <th class="text-center" style="width: 85px">P</th>
                                <th class="text-center" style="width: 120px">Total</th>
                                <th style="width: 210px" class="text-center no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groups as $group)
                                @php
                                    $maleCount = (int) ($group->male_count ?? 0);
                                    $femaleCount = (int) ($group->female_count ?? 0);
                                    $totalCount = (int) ($group->students_count ?? 0);
                                    $unknownGenderCount = max(0, $totalCount - $maleCount - $femaleCount);
                                @endphp
                                <tr>
                                    <td class="align-middle">{{ $loop->iteration }}</td>
                                    <td class="align-middle font-weight-bold">{{ $group->name }}</td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-primary px-2 py-1">{{ $maleCount }}</span>
                                    </td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-danger px-2 py-1">{{ $femaleCount }}</span>
                                    </td>
                                    <td class="align-middle text-center">
                                        <a href="{{ route('admin.student.index', ['student_group_id' => $group->id]) }}"
                                           class="badge badge-info px-2 py-1"
                                           title="Lihat daftar peserta di kelompok ini">
                                            {{ $totalCount }} Siswa
                                        </a>
                                        @if($unknownGenderCount > 0)
                                            <div class="small text-muted">{{ $unknownGenderCount }} blm isi JK</div>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center no-print">
                                        <a href="{{ route('admin.student.index', ['student_group_id' => $group->id]) }}"
                                           class="btn btn-info btn-xs"
                                           title="Lihat Peserta">
                                            <i class="fas fa-users"></i> Peserta
                                        </a>
                                        <button type="button"
                                                class="btn btn-warning btn-xs"
                                                data-toggle="modal"
                                                data-target="#editModal{{ $group->id }}">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form action="{{ route('admin.student_group.destroy', $group->id) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Hapus kelompok ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-danger btn-xs"
                                                    @if($totalCount > 0) disabled title="Pindahkan atau kosongkan peserta di kelompok ini terlebih dahulu" @endif>
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>

                                        <!-- Modal Edit -->
                                        <div class="modal fade text-left" id="editModal{{ $group->id }}">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h4 class="modal-title">Edit Kelompok</h4>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <form action="{{ route('admin.student_group.update', $group->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-body">
                                                            <div class="form-group">
                                                                <label>Nama Kelompok</label>
                                                                <input type="text" name="name" class="form-control" value="{{ $group->name }}" required>
                                                            </div>
                                                            @if($totalCount > 0)
                                                                <div class="form-check">
                                                                    <input type="hidden" name="sync_student_kelas" value="0">
                                                                    <input type="checkbox"
                                                                           name="sync_student_kelas"
                                                                           value="1"
                                                                           class="form-check-input"
                                                                           id="syncKelas{{ $group->id }}"
                                                                           checked>
                                                                    <label class="form-check-label" for="syncKelas{{ $group->id }}">
                                                                        Selaraskan kolom Kelas pada {{ $totalCount }} peserta di kelompok ini
                                                                    </label>
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="modal-footer justify-content-between">
                                                            <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- /Modal -->
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Belum ada kelompok peserta.
                                        @if($unsyncedStudentsCount > 0)
                                            Klik tombol <strong>Sinkronkan Otomatis Sekarang</strong> di atas untuk menarik kelas dari Data Peserta.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($groups->isNotEmpty())
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td colspan="2" class="text-right">Total Keseluruhan</td>
                                    <td class="text-center text-primary">{{ $summary['total_male'] }}</td>
                                    <td class="text-center text-danger">{{ $summary['total_female'] }}</td>
                                    <td class="text-center text-info">{{ $summary['total_students'] }} Siswa</td>
                                    <td class="no-print"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
