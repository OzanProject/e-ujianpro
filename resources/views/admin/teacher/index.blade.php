@extends('layouts.admin.app')

@section('title', 'Data Guru / Pengajar')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Data Guru / Pengajar</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Data Guru</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="icon fas fa-check-circle"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="icon fas fa-exclamation-triangle"></i> {{ session('warning') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="icon fas fa-ban"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <!-- Summary Info Boxes -->
        <div class="row">
            <div class="col-6 col-md-3">
                <div class="info-box shadow-sm mb-3">
                    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-chalkboard-teacher"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Guru</span>
                        <span class="info-box-number">{{ $stats['total'] }} <small>Akun</small></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="info-box shadow-sm mb-3">
                    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-user-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Aktif</span>
                        <span class="info-box-number">{{ $stats['active'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="info-box shadow-sm mb-3">
                    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-user-clock"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pending</span>
                        <span class="info-box-number">{{ $stats['pending'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="info-box shadow-sm mb-3">
                    <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-user-slash"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Suspended</span>
                        <span class="info-box-number">{{ $stats['suspended'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title mb-2 mb-md-0">Daftar Guru / Pengajar</h3>
                        <div class="card-tools ml-auto">
                            <a href="{{ route('admin.teacher.export_pdf', request()->query()) }}" target="_blank" class="btn btn-danger btn-sm mr-1 btn-print-with-date">
                                <i class="fas fa-file-pdf"></i> Export PDF (F4)
                            </a>
                            <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#importExcelModal">
                                <i class="fas fa-file-excel"></i> Import Excel
                            </button>
                            <a href="{{ route('admin.teacher.create') }}" class="btn btn-primary btn-sm ml-1">
                                <i class="fas fa-plus"></i> Tambah Guru
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Filter & Search -->
                        <form action="{{ route('admin.teacher.index') }}" method="GET" class="mb-3">
                            <div class="row">
                                <div class="col-md-2 mb-2">
                                    <input type="text"
                                           name="q"
                                           value="{{ request('q') }}"
                                           class="form-control form-control-sm"
                                           placeholder="Cari nama atau email...">
                                </div>
                                <div class="col-md-2 mb-2">
                                    <select name="subject_id" class="form-control form-control-sm">
                                        <option value="">-- Semua Mapel --</option>
                                        @foreach($subjects as $subj)
                                            <option value="{{ $subj->id }}" {{ request('subject_id') == $subj->id ? 'selected' : '' }}>
                                                {{ $subj->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <select name="tag_id" class="form-control form-control-sm">
                                        <option value="">-- Semua Tag --</option>
                                        @foreach($tags as $tag)
                                            <option value="{{ $tag->id }}" {{ request('tag_id') == $tag->id ? 'selected' : '' }}>
                                                {{ $tag->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <select name="status" class="form-control form-control-sm">
                                        <option value="">-- Semua Status --</option>
                                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <select name="sort" class="form-control form-control-sm">
                                        <option value="name_asc" {{ request('sort', 'name_asc') === 'name_asc' ? 'selected' : '' }}>Urut: Nama (A-Z)</option>
                                        <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Urut: Terbaru</option>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2 d-flex">
                                    <button type="submit" class="btn btn-primary btn-sm flex-fill mr-1">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    @if(request()->anyFilled(['q', 'status', 'subject_id', 'tag_id', 'sort']))
                                        <a href="{{ route('admin.teacher.index') }}" class="btn btn-default btn-sm" title="Reset Filter">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </form>

                        @include('admin.partials.bulk_actions_bar', [
                            'resetRoute' => route('admin.teacher.bulk_reset_password'),
                            'deleteRoute' => route('admin.teacher.bulk_destroy'),
                            'entityLabel' => 'guru',
                        ])

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 38px" class="text-center">
                                            <input type="checkbox" id="check-all" title="Pilih semua">
                                        </th>
                                        <th style="width: 45px">#</th>
                                        <th>Nama</th>
                                        <th>Email (Username)</th>
                                        <th>Mata Pelajaran Diampu</th>
                                        <th class="text-center">Pengawas</th>
                                        <th class="text-center">Status</th>
                                        <th style="width: 225px" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($teachers as $teacher)
                                        <tr>
                                            <td class="align-middle text-center">
                                                <input type="checkbox" class="item-check" value="{{ $teacher->id }}">
                                            </td>
                                            <td class="align-middle">{{ $loop->iteration + $teachers->firstItem() - 1 }}</td>
                                            <td class="align-middle">
                                                <div class="font-weight-bold">{{ $teacher->name }}</div>
                                                <small class="text-muted">Terdaftar: @tgl($teacher->created_at)</small>
                                            </td>
                                            <td class="align-middle">{{ $teacher->email }}</td>
                                            <td class="align-middle">
                                                @forelse($teacher->subjects as $subj)
                                                    <span class="badge badge-light border mb-1">{{ $subj->name }}</span>
                                                @empty
                                                    <span class="text-muted small">Belum ada mapel</span>
                                                @endforelse
                                                @if($teacher->relationLoaded('tags') && $teacher->tags->isNotEmpty())
                                                    <div class="mt-1">
                                                        @foreach($teacher->tags as $tag)
                                                            <span class="badge badge-info mb-1"><i class="fas fa-tag mr-1"></i>{{ $tag->name }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="align-middle text-center">
                                                @if($teacher->proctor_assignments_count > 0)
                                                    <span class="badge badge-primary">{{ $teacher->proctor_assignments_count }} Sesi</span>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td class="align-middle text-center">
                                                @if($teacher->status == 'active')
                                                    <span class="badge badge-success badge-pill">Active</span>
                                                @elseif($teacher->status == 'pending')
                                                    <span class="badge badge-warning badge-pill">Pending</span>
                                                @else
                                                    <span class="badge badge-danger badge-pill">{{ ucfirst($teacher->status) }}</span>
                                                @endif
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    @if($teacher->status == 'pending')
                                                        <form action="{{ route('admin.teacher.approve', $teacher->id) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="btn btn-success btn-sm" title="Approve">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    @elseif($teacher->status == 'active')
                                                        <form action="{{ route('admin.teacher.suspend', $teacher->id) }}" method="POST" onsubmit="return confirm('Suspend akun guru ini? Guru tidak akan bisa login.');">
                                                            @csrf
                                                            <button type="submit" class="btn btn-warning btn-sm" title="Suspend">
                                                                <i class="fas fa-ban"></i>
                                                            </button>
                                                        </form>
                                                    @elseif($teacher->status == 'suspended')
                                                        <form action="{{ route('admin.teacher.activate', $teacher->id) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="btn btn-success btn-sm" title="Aktifkan Kembali">
                                                                <i class="fas fa-power-off"></i>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if($teacher->status == 'active')
                                                        <a href="{{ route('admin.teacher.assign_proctor', $teacher->id) }}" class="btn btn-primary btn-sm ml-1" title="Atur Penugasan Pengawas">
                                                            <i class="fas fa-user-shield"></i>
                                                        </a>
                                                    @endif

                                                    <a href="{{ route('admin.teacher.edit', $teacher->id) }}" class="btn btn-info btn-sm ml-1" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('admin.teacher.reset_password', $teacher->id) }}" method="POST" class="ml-1 d-inline" onsubmit="return confirm('Reset password akun guru ini menjadi default 12345678?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-secondary btn-sm" title="Reset Password (12345678)">
                                                            <i class="fas fa-key"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('admin.teacher.destroy', $teacher->id) }}" method="POST" class="ml-1 d-inline" onsubmit="return confirm('Yakin ingin menghapus guru ini?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">Belum ada data guru yang sesuai.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                <label for="per_page" class="mb-0 mr-2 text-muted small">Tampilkan:</label>
                                <select id="per_page" class="form-control form-control-sm" style="width: auto;" onchange="window.location.href=this.value;">
                                    @php
                                        $currentPerPage = (int) request('per_page', 25);
                                    @endphp
                                    @foreach([10, 25, 50, 100] as $option)
                                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $option]) }}" {{ $currentPerPage === $option ? 'selected' : '' }}>
                                            {{ $option }} Baris
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                {{ $teachers->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Import Excel Modal -->
<div class="modal fade" id="importExcelModal" tabindex="-1" role="dialog" aria-labelledby="importExcelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importExcelModalLabel">Import Data Guru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('admin.teacher.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Gunakan template Excel yang disediakan untuk mengimport data guru beserta mata pelajaran yang diampu.
                        <br>
                        <a href="{{ route('admin.teacher.template') }}" class="btn btn-sm btn-info mt-2">
                            <i class="fa fa-download"></i> Download Template Excel
                        </a>
                    </div>

                    <div class="form-group">
                        <label>File Excel (.xlsx, .xls, .csv)</label>
                        <input type="file" name="file" class="form-control" accept=".xlsx, .xls, .csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-upload"></i> Import Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
