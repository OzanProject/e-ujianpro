@extends('layouts.admin.app')

@section('title', 'Paket Soal')
@section('page_title', 'Paket Soal')

@section('content')
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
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
            <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div class="mb-2 mb-md-0">
                    <h6 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-box-open text-primary mr-2"></i> Daftar Paket Soal
                    </h6>
                    <small class="text-muted">Kelompokkan, filter, dan urutkan paket ujian berdasarkan mata pelajaran</small>
                </div>
                <div class="card-tools">
                    <a href="{{ route($baseRoute . '.create') }}" class="btn btn-primary btn-sm font-weight-bold shadow-sm rounded-pill px-3">
                        <i class="fas fa-plus mr-1"></i> Buat Paket Baru
                    </a>
                </div>
            </div>

            <div class="card-body bg-light p-3 p-md-4 border-bottom">
                <form action="{{ route($baseRoute . '.index') }}" method="GET">
                    <div class="row align-items-end">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Cari Paket / Kode</label>
                            <div class="input-group shadow-sm rounded-lg bg-white">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-0 text-muted"><i class="fas fa-search"></i></span>
                                </div>
                                <input type="search" name="search" value="{{ request('search') }}" class="form-control border-0 bg-white shadow-none" placeholder="Nama paket, kode, atau mapel...">
                            </div>
                        </div>

                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Filter Mapel</label>
                            <select name="subject_id" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark" onchange="this.form.submit()">
                                <option value="">-- Semua Mata Pelajaran --</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" {{ (string) request('subject_id') === (string) $subject->id ? 'selected' : '' }}>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Urutkan Data</label>
                            <select name="sort" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark" onchange="this.form.submit()">
                                <option value="subject_asc" {{ $sort === 'subject_asc' ? 'selected' : '' }}>Mapel (A - Z)</option>
                                <option value="subject_desc" {{ $sort === 'subject_desc' ? 'selected' : '' }}>Mapel (Z - A)</option>
                                <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Nama Paket (A - Z)</option>
                                <option value="name_desc" {{ $sort === 'name_desc' ? 'selected' : '' }}>Nama Paket (Z - A)</option>
                                <option value="questions_desc" {{ $sort === 'questions_desc' ? 'selected' : '' }}>Jumlah Soal Terbanyak</option>
                                <option value="questions_asc" {{ $sort === 'questions_asc' ? 'selected' : '' }}>Jumlah Soal Tersedikit</option>
                                <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Terbaru Dibuat</option>
                                <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Terlama Dibuat</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="text-xs font-weight-bold text-uppercase text-muted mb-1">Tampilkan</label>
                            <div class="d-flex">
                                <select name="per_page" class="form-control border-0 shadow-sm rounded-lg font-weight-bold text-dark mr-2" onchange="this.form.submit()">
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

                    @if(request()->filled('search') || request()->filled('subject_id') || request('sort', 'subject_asc') !== 'subject_asc' || (int) request('per_page', 10) !== 10)
                        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap">
                            <small class="text-muted">
                                Menemukan <strong>{{ $packages->total() }}</strong> paket soal.
                            </small>
                            <a href="{{ route($baseRoute . '.index') }}" class="btn btn-link btn-sm text-danger font-weight-bold p-0">
                                <i class="fas fa-times-circle mr-1"></i> Reset Filter &amp; Urutan
                            </a>
                        </div>
                    @endif
                </form>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-nowrap mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 50px" class="text-center">#</th>
                                <th>Mata Pelajaran</th>
                                <th>Nama Paket</th>
                                <th>Kode</th>
                                <th class="text-center">Jumlah Soal</th>
                                <th class="text-center" style="width: 220px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($packages as $package)
                                <tr>
                                    <td class="text-center align-middle">{{ $loop->iteration + $packages->firstItem() - 1 }}</td>
                                    <td class="align-middle">
                                        <span class="badge badge-light border text-primary px-2 py-1 font-weight-bold">
                                            {{ $package->subject->name ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="align-middle font-weight-bold text-dark">
                                        {{ $package->name }}
                                        @if(($package->exam_sessions_count ?? 0) > 0)
                                            <span class="badge badge-secondary ml-1" title="Digunakan pada {{ $package->exam_sessions_count }} sesi ujian">
                                                {{ $package->exam_sessions_count }} Sesi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="align-middle">{{ $package->code ?? '-' }}</td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-info px-2 py-1" style="font-size: 0.85rem;">
                                            {{ $package->questions_count }} / {{ $package->available_questions_count }} Soal
                                        </span>
                                        @if($package->questions_count < $package->available_questions_count)
                                            <div class="mt-2">
                                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill" data-toggle="modal" data-target="#syncModal{{ $package->id }}" title="Sinkronkan soal dari Bank Soal">
                                                    <i class="fas fa-sync-alt mr-1"></i> Tarik Soal
                                                </button>

                                                <!-- Modal Sync By Tag -->
                                                <div class="modal fade" id="syncModal{{ $package->id }}" tabindex="-1" role="dialog" aria-labelledby="syncModalLabel{{ $package->id }}" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered" role="document">
                                                        <div class="modal-content">
                                                            <form action="{{ route($baseRoute . '.sync_all', $package->id) }}" method="POST">
                                                                @csrf
                                                                <div class="modal-header bg-success text-white">
                                                                    <h5 class="modal-title" id="syncModalLabel{{ $package->id }}">
                                                                        <i class="fas fa-cloud-download-alt mr-2"></i> Tarik Soal ke Paket
                                                                    </h5>
                                                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body text-left text-wrap">
                                                                    <p>Tarik soal dari Bank Soal untuk mata pelajaran <strong>{{ $package->subject->name ?? '-' }}</strong>.</p>
                                                                    <div class="form-group">
                                                                        <label for="tag{{ $package->id }}" class="font-weight-bold">Berdasarkan Tag / Label (Opsional)</label>
                                                                        <input type="text" name="tag" id="tag{{ $package->id }}" class="form-control" placeholder="Contoh: Kelas 7">
                                                                        <small class="text-muted mt-1 d-block">
                                                                            Ketikan nama tag jika hanya ingin menarik soal tertentu.<br>
                                                                            <strong>Biarkan KOSONG</strong> jika ingin menarik <strong>SEMUA</strong> soal ke paket ini.
                                                                        </small>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer bg-light">
                                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Batal</button>
                                                                    <button type="submit" class="btn btn-success rounded-pill px-4"><i class="fas fa-sync-alt mr-1"></i> Mulai Tarik Soal</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        <form action="{{ route($baseRoute . '.destroy', $package->id) }}" method="POST" onsubmit="return confirm('Hapus paket ini?');" class="mb-0">
                                            @csrf
                                            @method('DELETE')
                                            <div class="btn-group shadow-sm">
                                                <a href="{{ route($baseRoute . '.preview', $package->id) }}" class="btn btn-default btn-sm" title="Preview Soal">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route($baseRoute . '.show', $package->id) }}" class="btn btn-info btn-sm" title="Kelola Soal">
                                                    <i class="fas fa-list mr-1"></i> Kelola
                                                </a>
                                                <a href="{{ route($baseRoute . '.edit', $package->id) }}" class="btn btn-warning btn-sm" title="Edit Info">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus" {{ ($package->exam_sessions_count ?? 0) > 0 ? 'disabled' : '' }}>
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-folder-open fa-3x mb-3 text-gray-300"></i>
                                        <br>Belum ada paket soal yang sesuai filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <small class="text-muted mb-2 mb-md-0">
                        @if($packages->total() > 0)
                            Menampilkan {{ $packages->firstItem() }} - {{ $packages->lastItem() }} dari {{ $packages->total() }} paket soal
                        @else
                            Tidak ada data untuk ditampilkan
                        @endif
                    </small>
                    <div>
                        {{ $packages->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
