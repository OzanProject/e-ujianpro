@extends('layouts.admin.app')

@section('title', 'Koreksi Jawaban')
@section('page_title', 'Koreksi Jawaban: ' . ($attempt->student?->name ?? 'Peserta'))

@section('content')
    <div class="row mb-3">
        <div class="col-12">
            <a href="{{ route($baseRoute . '.show', $attempt->exam_session_id) }}" class="btn btn-default btn-sm rounded-pill px-3">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Peserta
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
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

            <form action="{{ route($baseRoute . '.update', $attempt->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title">Detail Ujian</h3>
                        <div class="card-tools">
                            Total Skor Saat Ini:
                            <strong id="live-total-score">{{ number_format((float) $attempt->score, 2) }}</strong>
                        </div>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-3">Mapel</dt>
                            <dd class="col-sm-9">{{ $attempt->examSession?->subject?->name ?? '-' }}</dd>
                            <dt class="col-sm-3">Judul Ujian</dt>
                            <dd class="col-sm-9">{{ $attempt->examSession?->title ?? '-' }}</dd>
                            <dt class="col-sm-3">Skor Objektif (PG Otomatis)</dt>
                            <dd class="col-sm-9">
                                <span class="badge badge-info px-2 py-1" id="objective-score-display">{{ number_format($objectiveScore, 2) }}</span>
                                <small class="text-muted ml-2">Dihitung otomatis oleh sistem dan tidak tertimpa saat menyimpan nilai esai.</small>
                            </dd>
                            <dt class="col-sm-3">Skor Esai (Koreksi Guru)</dt>
                            <dd class="col-sm-9">
                                <span class="badge badge-warning px-2 py-1" id="live-essay-score">{{ number_format($essayScore, 2) }}</span>
                            </dd>
                        </dl>
                    </div>
                </div>

                @foreach($attempt->answers as $index => $answer)
                    @php
                        $question = $answer->question;
                        $qType = $question->type ?? 'multiple_choice';
                    @endphp
                    <div class="card card-outline {{ $qType == 'essay' ? 'card-warning' : 'card-success' }}">
                        <div class="card-header">
                            <h3 class="card-title">
                                Soal #{{ $index + 1 }}
                                <span class="badge {{ $qType == 'essay' ? 'badge-warning' : 'badge-info' }}">
                                    @if($qType == 'essay')
                                        Essay
                                    @elseif($qType == 'multiple_choice_complex')
                                        Pilgan Kompleks
                                    @elseif($qType == 'boolean_grid')
                                        Benar / Salah
                                    @elseif($qType == 'matching')
                                        Menjodohkan
                                    @else
                                        Pilgan
                                    @endif
                                </span>
                            </h3>
                        </div>
                        <div class="card-body">
                            <p class="font-weight-bold">{!! $question->content ?? '-' !!}</p>

                            <hr>
                            <strong>Jawaban Siswa:</strong>
                            <div class="p-2 bg-light border rounded mt-2">
                                @if($qType == 'multiple_choice')
                                    <div class="d-inline-block">{!! $answer->option->content ?? '(Tidak Menjawab)' !!}</div>
                                    @if(optional($answer->option)->is_correct)
                                        <i class="fas fa-check-circle text-success ml-2"></i> (Benar)
                                    @else
                                        <i class="fas fa-times-circle text-danger ml-2"></i> (Salah)
                                        <br><small class="text-success">Jawaban Benar:
                                            <div class="d-inline-block">{!! $question->options->where('is_correct', true)->first()->content ?? '-' !!}</div></small>
                                    @endif
                                @elseif($qType == 'multiple_choice_complex')
                                    @php
                                        $selectedIds = json_decode($answer->answer_text, true) ?? [];
                                        $selectedOptions = $question->options->whereIn('id', $selectedIds);
                                        $correctOptions = $question->options->where('is_correct', true);
                                    @endphp
                                    @if($selectedOptions->isEmpty())
                                        (Tidak Menjawab)
                                    @else
                                        <ul class="mb-2 pl-3">
                                        @foreach($selectedOptions as $opt)
                                            <li>
                                                <div class="d-inline-block">{!! $opt->content !!}</div>
                                                @if($opt->is_correct)
                                                    <i class="fas fa-check-circle text-success ml-1" title="Benar"></i>
                                                @else
                                                    <i class="fas fa-times-circle text-danger ml-1" title="Salah"></i>
                                                @endif
                                            </li>
                                        @endforeach
                                        </ul>
                                    @endif
                                    <hr>
                                    <small class="text-success"><strong>Jawaban Benar:</strong>
                                    <ul class="pl-3 mb-0">
                                        @foreach($correctOptions as $cOpt)
                                            <li><div class="d-inline-block">{!! $cOpt->content !!}</div></li>
                                        @endforeach
                                    </ul>
                                    </small>
                                @elseif($qType == 'boolean_grid')
                                    @php
                                        $gridAnswers = json_decode($answer->answer_text, true) ?? [];
                                    @endphp
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Pernyataan</th>
                                                    <th class="text-center">Jawaban Siswa</th>
                                                    <th class="text-center">Kunci</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($question->options as $opt)
                                                    @php
                                                        $studentVal = isset($gridAnswers[$opt->id]) ? (string) $gridAnswers[$opt->id] : null;
                                                        $expectedVal = $opt->is_correct ? '1' : '0';
                                                    @endphp
                                                    <tr>
                                                        <td>{!! $opt->content !!}</td>
                                                        <td class="text-center">
                                                            @if($studentVal === '1')
                                                                <span class="badge badge-success">Benar</span>
                                                            @elseif($studentVal === '0')
                                                                <span class="badge badge-danger">Salah</span>
                                                            @else
                                                                <span class="badge badge-secondary">Kosong</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="badge {{ $expectedVal === '1' ? 'badge-success' : 'badge-danger' }}">
                                                                {{ $expectedVal === '1' ? 'Benar' : 'Salah' }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @elseif($qType == 'matching')
                                    @php
                                        $matchAnswers = json_decode($answer->answer_text, true) ?? [];
                                        $optionsById = $question->options->keyBy('id');
                                    @endphp
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Premis (Sisi Kiri)</th>
                                                    <th>Jawaban Siswa</th>
                                                    <th>Kunci Pasangan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($question->matchingPairs() as $opt)
                                                    @php
                                                        $chosenId = $matchAnswers[$opt->id] ?? null;
                                                        $chosenOpt = $chosenId ? $optionsById->get((int) $chosenId) : null;
                                                        $pairRight = $chosenOpt && trim((string) $chosenOpt->match_content) === trim((string) $opt->match_content);
                                                    @endphp
                                                    <tr>
                                                        <td>{!! $opt->content !!}</td>
                                                        <td>
                                                            @if($chosenOpt)
                                                                <span class="badge {{ $pairRight ? 'badge-success' : 'badge-danger' }}">
                                                                    {!! strip_tags($chosenOpt->match_content) !!}
                                                                </span>
                                                            @else
                                                                <span class="badge badge-secondary">Kosong</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-success font-weight-bold">{!! $opt->match_content !!}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="mb-0">{!! nl2br(e($answer->answer_text ?? '(Tidak Menjawab)')) !!}</p>
                                @endif
                            </div>

                            @if($qType == 'essay')
                                <div class="form-group mt-3 mb-0">
                                    <label>Nilai / Skor Esai</label>
                                    <input type="number" step="0.01" min="0" name="scores[{{ $answer->id }}]"
                                        class="form-control col-md-2 essay-score-input"
                                        value="{{ $answer->score ?? 0 }}">
                                </div>
                            @else
                                @php
                                    $displayObjScore = ($answer->score > 0 || !$answer->is_correct)
                                        ? (float) $answer->score
                                        : ($totalQuestions > 0 ? round(100 / $totalQuestions, 2) : 0);
                                @endphp
                                <div class="mt-3">
                                    <span class="text-muted text-sm">Skor Otomatis (PG):</span>
                                    <span class="badge {{ $answer->is_correct ? 'badge-success' : 'badge-danger' }} ml-1 px-2 py-1">
                                        {{ number_format($displayObjScore, 2) }} ({{ $answer->is_correct ? 'Benar' : 'Salah' }})
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="card">
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary btn-lg btn-block">Simpan Hasil Koreksi</button>
                        <a href="{{ route($baseRoute . '.show', $attempt->exam_session_id) }}"
                            class="btn btn-default btn-block">Batal</a>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const objectiveScore = {{ (float) $objectiveScore }};
        const essayInputs = document.querySelectorAll('.essay-score-input');
        const essayBadge = document.getElementById('live-essay-score');
        const totalBadge = document.getElementById('live-total-score');

        function refreshPreview() {
            let essayTotal = 0;
            essayInputs.forEach(input => {
                const val = parseFloat(input.value);
                if (!isNaN(val) && val >= 0) {
                    essayTotal += val;
                }
            });

            if (essayBadge) essayBadge.textContent = essayTotal.toFixed(2);
            if (totalBadge) totalBadge.textContent = (objectiveScore + essayTotal).toFixed(2);
        }

        essayInputs.forEach(input => input.addEventListener('input', refreshPreview));
    });
</script>
@endpush