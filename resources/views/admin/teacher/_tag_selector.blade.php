@php
    $selectedTagIds = old('tags', (isset($teacher) && $teacher->relationLoaded('tags')) ? $teacher->tags->pluck('id')->all() : []);
@endphp

<div class="form-group">
    <label>Tingkat / Tag Mengajar <small class="text-muted">(Opsional &mdash; untuk membedakan guru di mapel yang sama)</small></label>
    <div class="bg-light border rounded p-3">
        @if($tags->isNotEmpty())
            <div class="row mb-2">
                @foreach($tags as $tag)
                    <div class="col-md-4 mb-1">
                        <div class="custom-control custom-checkbox">
                            <input class="custom-control-input"
                                   type="checkbox"
                                   id="teacher_tag_{{ $tag->id }}"
                                   name="tags[]"
                                   value="{{ $tag->id }}"
                                   {{ in_array($tag->id, $selectedTagIds) ? 'checked' : '' }}>
                            <label for="teacher_tag_{{ $tag->id }}" class="custom-control-label">
                                <i class="fas fa-tag text-info mr-1"></i>{{ $tag->name }}
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <input type="text"
               name="new_tags"
               value="{{ old('new_tags') }}"
               class="form-control form-control-sm @error('new_tags') is-invalid @enderror"
               placeholder="Tambah tag baru jika belum ada (pisahkan koma, contoh: Kelas 7, Kelas 9)">
        @error('new_tags')
            <span class="error invalid-feedback">{{ $message }}</span>
        @enderror
        <small class="form-text text-muted mb-0">
            Jika diisi (misal <code>Kelas 7</code> untuk Pa Risjan), guru ini di Bank Soal &amp; Paket Soal hanya melihat/mengelola soal yang memiliki Tag tersebut. Kosongkan jika guru mengakses seluruh tag di mapelnya.
        </small>
    </div>
</div>
