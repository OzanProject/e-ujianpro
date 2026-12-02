@extends('layouts.admin.app')

@section('title', 'Data Mata Pelajaran')
@section('page_title', 'Data Mata Pelajaran')

@section('content')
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

        <div class="alert alert-info shadow-sm border-0 mb-3">
            <i class="fas fa-lightbulb mr-1"></i>
            <strong>Tips Pengelompokan Guru &amp; Mapel:</strong> Jika satu mata pelajaran diampu oleh guru berbeda per jenjang (contoh: <em>Matematika Kelas 7</em> oleh Pa Risjan dan <em>Matematika Kelas 9</em> oleh Pa Nurjaman), buatlah mata pelajaran terpisah per tingkat agar bank soal, KKM, jadwal ujian, dan hak akses koreksi guru otomatis terpisah.
        </div>

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title mb-2 mb-md-0">Daftar Mata Pelajaran ({{ $subjects->count() }})</h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('admin.subject.export_pdf', request()->query()) }}" target="_blank" class="btn btn-danger btn-sm mr-1 btn-print-with-date">
                        <i class="fas fa-file-pdf"></i> Export PDF (F4)
                    </a>
                    <a href="{{ route('admin.subject.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Mapel
                    </a>
                </div>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.subject.index') }}" method="GET" class="mb-3">
                    <div class="row">
                        <div class="col-md-5 mb-2">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari kode atau nama mata pelajaran...">
                        </div>
                        <div class="col-md-3 mb-2 d-flex">
                            <button type="submit" class="btn btn-primary btn-sm mr-1">
                                <i class="fas fa-search"></i> Cari
                            </button>
                            @if(request()->filled('q'))
                                <a href="{{ route('admin.subject.index') }}" class="btn btn-default btn-sm" title="Reset Pencarian">
                                    <i class="fas fa-undo"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </form>

                @include('admin.partials.bulk_actions_bar', [
                    'deleteRoute' => route('admin.subject.bulk_destroy'),
                    'entityLabel' => 'mata pelajaran',
                ])

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 38px" class="text-center">
                                    <input type="checkbox" id="check-all" title="Pilih semua">
                                </th>
                                <th style="width: 45px">#</th>
                                <th style="width: 120px">Kode</th>
                                <th>Nama Mata Pelajaran</th>
                                <th>Guru Pengampu</th>
                                <th style="width: 80px" class="text-center">KKM</th>
                                <th style="width: 130px">Dibuat Pada</th>
                                <th style="width: 110px" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subjects as $subject)
                                <tr>
                                    <td class="align-middle text-center">
                                        <input type="checkbox" class="item-check" value="{{ $subject->id }}">
                                    </td>
                                    <td class="align-middle">{{ $loop->iteration }}</td>
                                    <td class="align-middle"><span class="badge bg-info">{{ $subject->code }}</span></td>
                                    <td class="align-middle font-weight-bold">{{ $subject->name }}</td>
                                    <td class="align-middle">
                                        @forelse($subject->teachers as $teacher)
                                            <span class="badge badge-light border mb-1">{{ $teacher->name }}</span>
                                        @empty
                                            <span class="text-muted small">Belum ada guru</span>
                                        @endforelse
                                    </td>
                                    <td class="align-middle text-center"><span class="badge badge-success">{{ $subject->kkm ?? 75 }}</span></td>
                                    <td class="align-middle">@tgl($subject->created_at)</td>
                                    <td class="align-middle text-center">
                                        <div class="btn-group">
                                            <a href="{{ route('admin.subject.edit', $subject->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('admin.subject.destroy', $subject->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Hapus Mata Pelajaran ini?');">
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
                                    <td colspan="8" class="text-center py-4 text-muted">Belum ada data mata pelajaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
