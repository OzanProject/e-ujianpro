@extends('layouts.admin.app')

@section('title', 'Tambah Mata Pelajaran')
@section('page_title', 'Tambah Mata Pelajaran')

@section('content')
<div class="row">
    <div class="col-md-7">
        <div class="card card-primary shadow-sm">
            <div class="card-header">
                <h3 class="card-title">Form Tambah Mata Pelajaran</h3>
            </div>
            <form action="{{ route('admin.subject.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="code">Kode Mapel</label>
                        <input type="text"
                               class="form-control @error('code') is-invalid @enderror"
                               id="code"
                               name="code"
                               value="{{ old('code') }}"
                               maxlength="20"
                               placeholder="Contoh: MTK, BIN, IPA">
                        @error('code')
                            <span class="error invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="name">Nama Mata Pelajaran</label>
                        <input type="text"
                               class="form-control @error('name') is-invalid @enderror"
                               id="name"
                               name="name"
                               value="{{ old('name') }}"
                               placeholder="Contoh: Matematika">
                        @error('name')
                            <span class="error invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="kkm">Nilai KKM</label>
                        <input type="number"
                               class="form-control @error('kkm') is-invalid @enderror"
                               id="kkm"
                               name="kkm"
                               value="{{ old('kkm', 75) }}"
                               placeholder="Contoh: 75"
                               min="0"
                               max="100">
                        @error('kkm')
                            <span class="error invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <hr>
                    <div class="form-group mb-2">
                        <label class="d-block mb-1">
                            Buat Terpisah Per Tingkat Kelas <small class="text-muted">(Opsional &mdash; direkomendasikan jika guru berbeda tiap kelas)</small>
                        </label>
                        @php $oldLevels = old('levels', []); @endphp
                        <div class="bg-light border rounded p-3">
                            <div class="mb-2">
                                <span class="badge badge-primary mr-2">SMP</span>
                                @foreach(['7', '8', '9'] as $lvl)
                                    <div class="custom-control custom-checkbox custom-control-inline">
                                        <input type="checkbox"
                                               class="custom-control-input js-level-check"
                                               id="level_{{ $lvl }}"
                                               name="levels[]"
                                               value="{{ $lvl }}"
                                               {{ in_array($lvl, $oldLevels) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="level_{{ $lvl }}">Kelas {{ $lvl }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mb-2">
                                <span class="badge badge-info mr-2">SMA/SMK</span>
                                @foreach(['10', '11', '12'] as $lvl)
                                    <div class="custom-control custom-checkbox custom-control-inline">
                                        <input type="checkbox"
                                               class="custom-control-input js-level-check"
                                               id="level_{{ $lvl }}"
                                               name="levels[]"
                                               value="{{ $lvl }}"
                                               {{ in_array($lvl, $oldLevels) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="level_{{ $lvl }}">Kelas {{ $lvl }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div>
                                <span class="badge badge-secondary mr-2">SD</span>
                                @foreach(['1', '2', '3', '4', '5', '6'] as $lvl)
                                    <div class="custom-control custom-checkbox custom-control-inline">
                                        <input type="checkbox"
                                               class="custom-control-input js-level-check"
                                               id="level_{{ $lvl }}"
                                               name="levels[]"
                                               value="{{ $lvl }}"
                                               {{ in_array($lvl, $oldLevels) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="level_{{ $lvl }}">{{ $lvl }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div id="levelPreview" class="small text-primary mt-2 font-weight-bold d-none"></div>
                        </div>
                        <small class="form-text text-muted">
                            Biarkan tidak dicentang jika ingin membuat 1 mapel saja. Jika dicentang, sistem otomatis membuatkan mapel per tingkat (misal: <code>MTK-7</code> Matematika Kelas 7, <code>MTK-9</code> Matematika Kelas 9).
                        </small>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button>
                    <a href="{{ route('admin.subject.index') }}" class="btn btn-default float-right">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            const codeInput = document.getElementById('code');
            const nameInput = document.getElementById('name');
            const preview = document.getElementById('levelPreview');
            const checks = Array.from(document.querySelectorAll('.js-level-check'));

            function updatePreview() {
                const selected = checks.filter(c => c.checked).map(c => c.value);
                if (selected.length === 0) {
                    preview.classList.add('d-none');
                    preview.textContent = '';
                    return;
                }

                const baseCode = (codeInput.value.trim() || 'MAPEL').toUpperCase();
                const baseName = nameInput.value.trim() || 'Nama Mapel';
                const items = selected.map(lvl => `${baseCode}-${lvl} (${baseName} Kelas ${lvl})`);

                preview.classList.remove('d-none');
                preview.textContent = 'Akan dibuat: ' + items.join(', ');
            }

            checks.forEach(c => c.addEventListener('change', updatePreview));
            codeInput.addEventListener('input', updatePreview);
            nameInput.addEventListener('input', updatePreview);
            updatePreview();
        });
    })();
</script>
@endpush
