@extends('layouts.admin.app')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Edit Guru</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.teacher.index') }}">Data Guru</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">Form Edit Guru</h3>
                    </div>
                    <form action="{{ route('admin.teacher.update', $teacher->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <div class="form-group">
                                <label for="name">Nama Lengkap</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $teacher->name) }}" placeholder="Masukkan nama guru">
                                @error('name')
                                    <span class="error invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="email">Email (Username Login)</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $teacher->email) }}" placeholder="Masukkan email">
                                @error('email')
                                    <span class="error invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label>Mata Pelajaran yang Diampu</label>
                                <input type="text" id="subjectFilterInput" class="form-control form-control-sm mb-2" placeholder="Cari mapel atau kode (contoh: MTK-7, Kelas 9)...">
                                @php
                                    $selectedSubjects = old('subjects', $teacher->subjects->pluck('id')->all());
                                @endphp
                                <div class="row" id="subjectCheckboxList">
                                    @forelse($subjects as $subject)
                                        <div class="col-md-4 mb-1 subject-option-item" data-search="{{ mb_strtolower($subject->code . ' ' . $subject->name) }}">
                                            <div class="custom-control custom-checkbox">
                                                <input class="custom-control-input"
                                                       type="checkbox"
                                                       id="subject_{{ $subject->id }}"
                                                       name="subjects[]"
                                                       value="{{ $subject->id }}"
                                                       {{ in_array($subject->id, $selectedSubjects) ? 'checked' : '' }}>
                                                <label for="subject_{{ $subject->id }}" class="custom-control-label">
                                                    <span class="badge badge-light border mr-1">{{ $subject->code }}</span>{{ $subject->name }}
                                                </label>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-12">
                                            <p class="text-muted small mb-0">Belum ada mata pelajaran.</p>
                                        </div>
                                    @endforelse
                                </div>
                                @error('subjects')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            @include('admin.teacher._tag_selector', ['teacher' => $teacher])
                            <div class="form-group">
                                <label for="password">Password (Opsional)</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password">
                                <small class="text-muted">Isi hanya jika ingin mengubah password guru.</small>
                                @error('password')
                                    <span class="error invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="password_confirmation">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi Password">
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-warning">Update</button>
                            <a href="{{ route('admin.teacher.index') }}" class="btn btn-default float-right">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@include('admin.partials.subject_filter_script')
@endsection
