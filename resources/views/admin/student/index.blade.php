@extends('layouts.admin.app')

@section('title', 'Data Peserta')
@section('page_title', 'Data Peserta')

@section('content')

@push('styles')
    <style>
        .card-amount {
            font-size: 40px;
            font-weight: bold;
        }
        .card-title {
            font-size: 16px;
            font-weight: normal;
            color: #555;
        }
        .card.alert-warning {
            background-color: #fcf8e3;
            border-color: #faebcc;
            color: #8a6d3b;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            box-shadow: 0 1px 1px rgba(0,0,0,.05);
        }
        .alert-info {
            color: #31708f;
            background-color: #d9edf7;
            border-color: #bce8f1;
        }
    </style>
@endpush

    <!-- Actions / Toolbar (Replaces the Page Header buttons) -->
    <div class="row mb-3">
        <div class="col-12 text-right">
                <button type="button" class="btn btn-default btn-outline-secondary" data-toggle="modal" data-target="#filterModal"><i class="fa fa-filter"></i> Filter</button> 
                <a href="{{ route('admin.student.create') }}" class="btn btn-success">Tambah Baru</a> 
                
                <!-- Import Button -->
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#importExcelModal"><i class="fas fa-file-excel"></i> Import Excel</button>

                <a href="{{ route('admin.student.export') }}" class="btn btn-default btn-outline-secondary">Export Excel</a>
                <a href="{{ route('admin.student.export_pdf', request()->query()) }}" target="_blank" class="btn btn-danger btn-print-with-date"><i class="fas fa-file-pdf"></i> Export PDF (F4)</a> 
                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#broadcastWhatsappModal"><i class="fab fa-whatsapp"></i> Broadcast WA</button> 
                
                <a href="#" onclick="if(confirm('Apakah Anda yakin akan menghapus SEMUA data peserta? Peringatan: Data yang dihapus tidak dapat dikembalikan!')) { document.getElementById('delete-all-form').submit(); }" class="btn btn-danger">Hapus Semua Peserta</a> 
                <form id="delete-all-form" action="{{ route('admin.student.delete_all') }}" method="POST" style="display: none;">
                    @csrf
                </form>

                <button type="button" class="btn btn-default btn-outline-secondary" data-toggle="modal" data-target="#printCardsModal">Kartu Peserta</button> 
                <a href="{{ route('admin.student.upload_photo') }}" class="btn btn-default btn-outline-secondary">Upload Foto</a>							
        </div>
    </div>

    <!-- Info Alert -->
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info alert-dismissible" style="margin-bottom: 20px;">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <h4><i class="icon fa fa-info-circle"></i> Informasi</h4>
                <span class="">Anda dapat mengunduh daftar peserta dengan menekan tombol Export pada halaman ini. Jika ingin mengunduh data spesifik (misal kelompok tertentu), lakukan filtering data terlebih dahulu dengan tombol Filter.</span>
            </div>
        </div>
    </div>

    <!-- Stats Info Boxes -->
    <div class="row">
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-info elevation-1"><i class="fas fa-users"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Peserta</span>
                    <span class="info-box-number">
                        {{ $students->total() }}
                        <small>Siswa</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm mb-3">
                <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-chalkboard-teacher"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Guru / Pengawas</span>
                    <span class="info-box-number">
                        {{ \App\Models\User::where('created_by', auth()->id())->whereRole('proctor')->count() }}
                        <small>Akun</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="info-box shadow-sm mb-3">
                <span class="info-box-icon bg-success elevation-1"><i class="fas fa-door-open"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Ruangan Ujian</span>
                    <span class="info-box-number">
                        {{ $rooms->count() }}
                        <small>Ruangan</small>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Student Gender Stats -->
    <div class="row">
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box shadow-sm mb-3">
                <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-mars"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Laki-laki (L)</span>
                    <span class="info-box-number">
                        {{ $totalMale }}
                        <small>Siswa</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box shadow-sm mb-3">
                <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-venus"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Perempuan (P)</span>
                    <span class="info-box-number">
                        {{ $totalFemale }}
                        <small>Siswi</small>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="card shadow-sm mb-3">
                <div class="card-header p-2">
                    <h3 class="card-title mt-1 ml-2"><strong>Statistik Per Kelompok / Kelas</strong></h3>
                </div>
                <div class="card-body p-0" style="max-height: 200px; overflow-y: auto;">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th class="pl-3">Kelompok / Kelas</th>
                                <th class="text-center">L</th>
                                <th class="text-center">P</th>
                                <th class="text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($groupStats as $id => $stat)
                                <tr>
                                    <td class="pl-3">{{ $stat['name'] }}</td>
                                    <td class="text-center text-primary">{{ $stat['L'] }}</td>
                                    <td class="text-center text-danger">{{ $stat['P'] }}</td>
                                    <td class="text-center font-weight-bold">{{ $stat['L'] + $stat['P'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="row">
        <div class="col-12">
             <div class="card">
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                        </div>
                    @endif
                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('warning') }}
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-ban mr-1"></i> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                        </div>
                    @endif

                    @include('admin.partials.bulk_actions_bar', [
                        'resetRoute' => route('admin.student.bulk_reset_password'),
                        'deleteRoute' => route('admin.student.bulk_destroy'),
                        'entityLabel' => 'peserta',
                    ])

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 38px" class="text-center">
                                        <input type="checkbox" id="check-all" title="Pilih semua">
                                    </th>
                                    <th style="width: 10px">#</th>
                                    <th style="width: 60px">Foto</th>
                                    <th>Nama Lengkap</th>
                                    <th style="width: 50px" class="text-center">JK</th>
                                    <th>NIS/NISN/No.Peserta</th>
                                    <th>Ruangan</th>
                                    <th>Kelompok</th>
                                    <th>Kelas</th>
                                    <th style="width: 165px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($students as $student)
                                    <tr>
                                        <td class="text-center align-middle">
                                            <input type="checkbox" class="item-check" value="{{ $student->id }}">
                                        </td>
                                        <td>{{ $loop->iteration + $students->firstItem() - 1 }}</td>
                                        <td class="text-center">
                                            @if($student->photo)
                                                <img src="{{ asset('storage/' . $student->photo) }}" class="img-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                            @else
                                                <img src="{{ asset('dist/img/user2-160x160.jpg') }}" class="img-circle" style="width: 40px; height: 40px; object-fit: cover; opacity: 0.5;">
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-bold">{{ $student->name }}</span>
                                            </div>
                                        </td>
                                        <td class="text-center">{{ $student->gender ?? '-' }}</td>
                                        <td>
                                              <div class="d-flex flex-column">
                                                  <span class="badge badge-light border mb-1">{{ $student->nis ?? '-' }}</span>
                                                  @if($student->nisn)
                                                      <small class="text-muted"><i class="fas fa-id-card mr-1"></i> {{ $student->nisn }}</small>
                                                  @endif
                                                  @if($student->participant_number)
                                                      <small class="text-info"><i class="fas fa-ticket-alt mr-1"></i> {{ $student->participant_number }}</small>
                                                  @endif
                                              </div>
                                        </td>
                                        <td>
                                            @if($student->examRoom)
                                                <span class="badge badge-primary px-2 py-1"><i class="fas fa-door-open mr-1"></i> {{ $student->examRoom->name }}</span>
                                            @else
                                                <span class="badge badge-warning text-white px-2 py-1"><i class="fas fa-exclamation-circle mr-1"></i> Belum Ada</span>
                                            @endif
                                        </td>
                                        <td>{{ $student->group->name ?? ($student->kelas ?: '-') }}</td>
                                        <td>{{ $student->kelas ?? '-' }} {{ $student->jurusan ? '/ '.$student->jurusan : '' }}</td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="{{ route('admin.student.show', $student->id) }}" class="btn btn-info btn-xs" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.student.edit', $student->id) }}" class="btn btn-warning btn-xs ml-1" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="{{ route('admin.student.reset_password', $student->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Reset password peserta ini menjadi default 12345678?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-secondary btn-xs" title="Reset Password (12345678)">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.student.destroy', $student->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Hapus peserta ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-xs" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">
                                            <div class="alert alert-warning" style="margin: 10px;">
                                                <h4><i class="icon fa fa-warning"></i> Perhatian!</h4>
                                                Tidak ada data yang sesuai dengan kriteria pencarian Anda.
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="d-flex align-items-center">
                            <label for="per_page" class="mb-0 mr-2 text-muted">Tampilkan:</label>
                            <select id="per_page" class="form-control form-control-sm" style="width: auto;" onchange="window.location.href=this.value;">
                                @php
                                    $currentPerPage = request('per_page', 10);
                                    $options = [10, 20, 30, 50, 100];
                                @endphp
                                @foreach($options as $option)
                                    <option value="{{ request()->fullUrlWithQuery(['per_page' => $option]) }}" {{ $currentPerPage == $option ? 'selected' : '' }}>
                                        {{ $option }} Baris
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            {{ $students->appends(request()->input())->links() }}
                        </div>
                    </div>
                </div>
             </div>
        </div>
    </div>

    <!-- Filter Modal -->
    <div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="filterModalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="filterModalLabel">Filter Data Peserta</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <form action="{{ route('admin.student.index') }}" method="GET">
              <div class="modal-body">
                <div class="form-group">
                    <label>Pencarian (Nama/NIS)</label>
                    <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari Nama atau NIS...">
                </div>
                <div class="form-group">
                    <label>Kelompok Peserta (Rombel)</label>
                    <select name="student_group_id" class="form-control select2">
                        <option value="">-- Semua Kelompok --</option>
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}" {{ request('student_group_id') == $grp->id ? 'selected' : '' }}>{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Ruangan Ujian</label>
                    <select name="exam_room_id" class="form-control select2">
                        <option value="">-- Semua Status --</option>
                        <option value="null" {{ request('exam_room_id') == 'null' ? 'selected' : '' }}>Belum Punya Ruangan</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}" {{ request('exam_room_id') == $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Kelas</label>
                    <input type="text" name="kelas" class="form-control" value="{{ request('kelas') }}" placeholder="contoh: X-IPA, Kelas 1, dll">
                </div>
                <div class="form-group">
                    <label>Urutan Tabel</label>
                    <select name="sort" class="form-control">
                        <option value="kelas_name" {{ request('sort', 'kelas_name') == 'kelas_name' ? 'selected' : '' }}>Kelas &amp; Nama (A-Z)</option>
                        <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Nama Peserta (A-Z)</option>
                        <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Terbaru Ditambahkan</option>
                    </select>
                </div>
              </div>
              <div class="modal-footer">
                <a href="{{ route('admin.student.index') }}" class="btn btn-secondary">Reset</a>
                <button type="submit" class="btn btn-primary">Terapkan Filter</button>
              </div>
          </form>
        </div>
        </div>
      </div>



    <!-- Print Cards Modal -->
    <div class="modal fade" id="printCardsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cetak Kartu Peserta</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.student.cards') }}" method="GET" target="_blank">
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Opsi Cetak Foto</label>
                            <select name="show_photo" class="form-control">
                                <option value="1">Tampilkan Foto Siswa</option>
                                <option value="0">Sembunyikan Foto Siswa</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success btn-print-with-date" onclick="$('#printCardsModal').modal('hide')"><i class="fas fa-print"></i> Cetak Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Broadcast Whatsapp Modal -->
    <div class="modal fade" id="broadcastWhatsappModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Broadcast Whatsapp</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.student.broadcast.whatsapp') }}" method="POST" target="_blank">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pesan Whatsapp</label>
                            <textarea name="message" class="form-control" rows="5" placeholder="Halo {name}, username ujian kamu adalah {nis}." required></textarea>
                            <small class="text-muted">Gunakan <code>{name}</code> untuk nama siswa dan <code>{nis}</code> untuk NIS.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Lanjutkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Excel Modal -->
    <div class="modal fade" id="importExcelModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Peserta</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.student.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pilih Kelompok / Kelas (Opsional)</label>
                            <select name="student_group_id" id="import_student_group_id" class="form-control">
                                <option value="">-- Semua / Umum --</option>
                                @foreach($groups as $grp)
                                    <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Jika dipilih, semua siswa yang diimport akan masuk ke kelompok ini.</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> Gunakan template yang disediakan.
                            <br>
                            <a href="{{ route('admin.student.template') }}" id="btnDownloadTemplate" class="btn btn-sm btn-info mt-2">
                                <i class="fa fa-download"></i> Download Template Excel
                            </a>
                        </div>
                        
                        <div class="form-group">
                            <label>File Excel (.xlsx)</label>
                            <input type="file" name="file" class="form-control" required>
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

    @push('scripts')
    <script>
        $(document).ready(function() {
            $('#import_student_group_id').change(function() {
                var groupId = $(this).val();
                var baseUrl = "{{ route('admin.student.template') }}";
                
                if(groupId) {
                    $('#btnDownloadTemplate').attr('href', baseUrl + '?student_group_id=' + groupId);
                } else {
                    $('#btnDownloadTemplate').attr('href', baseUrl);
                }
            });
        });
    </script>
    @endpush
@endsection
