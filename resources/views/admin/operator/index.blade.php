@extends('layouts.admin.app')

@section('title', 'Data Operator')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Data Operator</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Data Operator</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-ban mr-1"></i> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title mb-2 mb-md-0">Daftar Operator Lembaga</h3>
                        <div class="card-tools ml-auto">
                            <a href="{{ route('admin.operator.export_pdf', request()->query()) }}" target="_blank" class="btn btn-danger btn-sm mr-1 btn-print-with-date">
                                <i class="fas fa-file-pdf"></i> Export PDF (F4)
                            </a>
                            <a href="{{ route('admin.operator.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Tambah Operator
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.operator.index') }}" method="GET" class="mb-3">
                            <div class="row">
                                <div class="col-md-5 mb-2">
                                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau email operator...">
                                </div>
                                <div class="col-md-3 mb-2 d-flex">
                                    <button type="submit" class="btn btn-primary btn-sm mr-1">
                                        <i class="fas fa-search"></i> Cari
                                    </button>
                                    @if(request()->filled('q'))
                                        <a href="{{ route('admin.operator.index') }}" class="btn btn-default btn-sm" title="Reset Pencarian">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </form>

                        @include('admin.partials.bulk_actions_bar', [
                            'resetRoute' => route('admin.operator.bulk_reset_password'),
                            'deleteRoute' => route('admin.operator.bulk_destroy'),
                            'entityLabel' => 'operator',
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
                                        <th>Email</th>
                                        <th>Terdaftar</th>
                                        <th style="width: 170px" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($operators as $operator)
                                        <tr>
                                            <td class="align-middle text-center">
                                                <input type="checkbox" class="item-check" value="{{ $operator->id }}">
                                            </td>
                                            <td class="align-middle">{{ $loop->iteration }}</td>
                                            <td class="align-middle font-weight-bold">{{ $operator->name }}</td>
                                            <td class="align-middle">{{ $operator->email }}</td>
                                            <td class="align-middle">{{ $operator->created_at->format('d M Y') }}</td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <a href="{{ route('admin.operator.edit', $operator->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('admin.operator.reset_password', $operator->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Reset password akun operator ini menjadi default 12345678?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-secondary btn-sm" title="Reset Password (12345678)">
                                                            <i class="fas fa-key"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('admin.operator.destroy', $operator->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Yakin ingin menghapus operator ini?');">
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
                                            <td colspan="6" class="text-center py-4 text-muted">Belum ada data operator.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
