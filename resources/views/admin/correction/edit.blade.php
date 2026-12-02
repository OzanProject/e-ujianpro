@extends('layouts.admin.app')

@section('title', 'Koreksi Jawaban')
@section('page_title', 'Koreksi Jawaban: ' . ($attempt->student?->name ?? 'Peserta'))

@section('content')
    <div class="row mb-3">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route($baseRoute . '.show', $attempt->exam_session_id) }}" class="btn btn-default btn-sm rounded-pill px-3">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Peserta
            </a>

            <div class="d-flex align-items-center" style="gap: 6px;">
                <span class="badge badge-light border px-3 py-2">
                    Peserta {{ $currentPosition }} / {{ max(1, $totalAttempts) }}
                </span>
                @if($prevAttemptId)
                    <a href="{{ route($baseRoute . '.edit', $prevAttemptId) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="fas fa-chevron-left mr-1"></i> Sebelumnya
                    </a>
                @endif
                @if($nextAttemptId)
                    <a href="{{ route($baseRoute . '.edit', $nextAttemptId) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        Berikutnya <i class="fas fa-chevron-right ml-1"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                    <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-lg mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            @endif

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

            <form action="{{ route($baseRoute . '.update', $attempt->id) }}" method="POST" id="correctionForm">
                @csrf
                @method('PUT')
                @if($nextAttemptId)
                    <input type="hidden" name="next_attempt_id" value="{{ $nextAttemptId }}">
                @endif

                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h3 class="card-title mb-0 font-weight-bold">
                                {{ $attempt->student?->name ?? 'Peserta' }}
                                <small class="ml-2 opacity-75">({{ $attempt->student?->nis ?? '-' }} &bull; {{ $attempt->student?->kelas ?? '-' }})</small>
                            </h3>
                        </div>
                        <div class="card-tools">
                            Total Skor:
                            <strong id="live-total-score">{{ number_format($displayTotalScore, 2) }}</strong>
                            <span class="badge {{ $displayTotalScore >= $kkm ? 'badge-success' : 'badge-danger' }} ml-2 px-2 py-1" id="header-kkm-status">
                                {{ $displayTotalScore >= $kkm ? 'Tuntas (≥ KKM ' . number_format($kkm, 0) . ')' : 'Belum Tuntas (< KKM ' . number_format($kkm, 0) . ')' }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body py-3">
                        <div class="row align-items-center">
                            <div class="col-md-7">
                                <div class="text-sm text-muted d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <span><strong>{{ $attempt->examSession?->subject?->name ?? '-' }}</strong> &bull; {{ $attempt->examSession?->title ?? '-' }}</span>
                                    <span class="badge badge-light border text-dark">
                                        KKM: {{ number_format($kkm, 0) }} ({{ $kkmSource }})
                                    </span>
                                    @if($attempt->exam_session_id)
                                        <button type="button" class="btn btn-outline-primary btn-xs px-2 py-0" data-toggle="modal" data-target="#kkmEditModal">
                                            <i class="fas fa-sliders-h mr-1"></i> Ubah KKM
                                        </button>
                                    @endif
                                </div>
                                <div class="mt-2 d-flex flex-wrap align-items-center" style="gap: 8px;">
                                    <span class="badge badge-info px-2 py-1" id="objective-score-display">
                                        Objektif: {{ number_format($objectiveScore, 2) }} ({{ $objectiveCorrectCount }}/{{ $objectiveQuestionsCount }} benar)
                                    </span>
                                    <span class="badge badge-warning px-2 py-1" id="live-essay-score-badge">
                                        Skor Esai: <span id="live-essay-score">{{ number_format($essayScore, 2) }}</span>
                                    </span>
                                    @if(!$usesScale && $totalQuestions > 0)
                                        <span class="badge badge-light border text-dark px-2 py-1">
                                            Bobot/soal: <strong>{{ number_format($perQuestionWeight, 2) }}</strong> ({{ $totalQuestions }} soal)
                                        </span>
                                    @elseif($usesScale)
                                        <span class="badge badge-light border text-dark px-2 py-1">
                                            Skala Grup Aktif
                                        </span>
                                    @endif
                                    @if($essayCount > 0)
                                        <span class="badge badge-light border text-dark px-2 py-1">
                                            Maks Total Esai: <strong>{{ number_format($essayMaxTotal, 2) }}</strong>
                                        </span>
                                    @endif
                                    <span class="badge badge-danger px-2 py-1 d-none" id="over-limit-warning">
                                        <i class="fas fa-exclamation-triangle mr-1"></i> Total melebihi 100
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-5 text-md-right mt-3 mt-md-0">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Filter Tampilan Soal">
                                    @if($essayCount > 0)
                                        <button type="button" class="btn btn-warning font-weight-bold mode-toggle-btn" data-mode="essay">
                                            <i class="fas fa-pen-fancy mr-1"></i> Fokus Esai Saja ({{ $essayCount }})
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary font-weight-bold mode-toggle-btn" data-mode="all">
                                            Semua Soal ({{ count($orderedItems) }})
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-primary font-weight-bold mode-toggle-btn" data-mode="all">
                                            Semua Soal ({{ count($orderedItems) }})
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach($orderedItems as $item)
                    @php
                        $question = $item['question'];
                        $answer = $item['answer'];
                        $questionNumber = $item['number'];
                        $qType = $question->type ?? 'multiple_choice';
                    @endphp
                    <div class="card card-outline {{ $qType === 'essay' ? 'card-warning' : 'card-success' }} question-card" data-question-type="{{ $qType }}">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title mb-0">
                                Soal #{{ $questionNumber }}
                                <span class="badge {{ $qType === 'essay' ? 'badge-warning' : 'badge-info' }} ml-1">
                                    @if($qType === 'essay')
                                        Essay
                                    @elseif($qType === 'multiple_choice_complex')
                                        Pilgan Kompleks
                                    @elseif($qType === 'boolean_grid')
                                        Benar / Salah
                                    @elseif($qType === 'matching')
                                        Menjodohkan
                                    @else
                                        Pilgan
                                    @endif
                                </span>
                            </h3>
                            @if($qType === 'essay' && $answer)
                                <span class="badge {{ (float) ($answer->score ?? 0) > 0 ? 'badge-success' : 'badge-secondary' }}">
                                    {{ (float) ($answer->score ?? 0) > 0 ? 'Sudah Dinilai' : 'Menunggu Nilai' }}
                                </span>
                            @endif
                        </div>
                        <div class="card-body">
                            @if($question->readingText)
                                <div class="alert bg-light border rounded mb-3">
                                    <div class="text-xs font-weight-bold text-uppercase text-primary mb-1">
                                        <i class="fas fa-book-open mr-1"></i> Wacana / Stimulus
                                    </div>
                                    <div>{!! $question->readingText->content !!}</div>
                                </div>
                            @endif

                            <div class="font-weight-bold mb-2">{!! $question->content ?? '-' !!}</div>

                            <hr>
                            <strong>Jawaban Siswa:</strong>
                            <div class="p-3 bg-light border rounded mt-2">
                                @if($qType === 'multiple_choice')
                                    <div class="d-inline-block">{!! $answer?->option?->content ?? '(Tidak Menjawab)' !!}</div>
                                    @if(optional($answer?->option)->is_correct)
                                        <i class="fas fa-check-circle text-success ml-2"></i> (Benar)
                                    @else
                                        <i class="fas fa-times-circle text-danger ml-2"></i> (Salah)
                                        <br><small class="text-success">Jawaban Benar:
                                            <div class="d-inline-block">{!! $question->options->where('is_correct', true)->first()->content ?? '-' !!}</div></small>
                                    @endif
                                @elseif($qType === 'multiple_choice_complex')
                                    @php
                                        $selectedIds = $answer && $answer->answer_text ? (json_decode($answer->answer_text, true) ?? []) : [];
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
                                @elseif($qType === 'boolean_grid')
                                    @php
                                        $gridAnswers = $answer && $answer->answer_text ? (json_decode($answer->answer_text, true) ?? []) : [];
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
                                @elseif($qType === 'matching')
                                    @php
                                        $matchAnswers = $answer && $answer->answer_text ? (json_decode($answer->answer_text, true) ?? []) : [];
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
                                    <p class="mb-0" style="font-size: 1rem; line-height: 1.6;">
                                        {!! $answer && trim((string) $answer->answer_text) !== '' ? nl2br(e($answer->answer_text)) : '<em class="text-muted">(Tidak Menjawab)</em>' !!}
                                    </p>
                                @endif
                            </div>

                            @if($qType === 'essay')
                                @php
                                    $currentEssayVal = old('essay_scores.' . $question->id, $answer ? ($answer->score ?? 0) : 0);
                                    $essayPresets = [0];
                                    if ($essayMaxPerQuestion > 0) {
                                        foreach ([0.25, 0.5, 0.75, 1.0] as $ratio) {
                                            $presetVal = round($essayMaxPerQuestion * $ratio, 2);
                                            if (!in_array($presetVal, $essayPresets, true)) {
                                                $essayPresets[] = $presetVal;
                                            }
                                        }
                                    } else {
                                        $essayPresets = [0, 5, 10, 15, 20];
                                    }
                                @endphp
                                <div class="form-group mt-3 mb-0">
                                    <label class="font-weight-bold" for="essay-input-{{ $question->id }}">
                                        Nilai / Skor Esai
                                        @if($essayMaxPerQuestion > 0)
                                            <span class="badge badge-light border text-dark ml-1">Bobot maks soal ini: {{ number_format($essayMaxPerQuestion, 2) }}</span>
                                        @endif
                                        @if(!$answer)
                                            <span class="text-xs font-weight-normal text-muted ml-1">(Siswa tidak mengisi jawaban — tetap bisa dinilai jika perlu)</span>
                                        @endif
                                    </label>
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                        <input type="number" step="any" min="0" max="100" name="essay_scores[{{ $question->id }}]"
                                            id="essay-input-{{ $question->id }}"
                                            class="form-control essay-score-input" style="max-width: 140px;"
                                            value="{{ $currentEssayVal }}">
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Preset Nilai">
                                            @foreach($essayPresets as $preset)
                                                @php
                                                    $presetLabel = fmod((float) $preset, 1.0) == 0.0
                                                        ? number_format($preset, 0)
                                                        : rtrim(rtrim(number_format($preset, 2), '0'), '.');
                                                @endphp
                                                <button type="button" class="btn btn-outline-secondary preset-score-btn"
                                                    data-target="essay-input-{{ $question->id }}" data-score="{{ $preset }}">
                                                    {{ $presetLabel }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @else
                                @php
                                    $isCorrectObj = $answer ? (bool) $answer->is_correct : false;
                                    $rawObjScore = $answer ? (float) $answer->score : 0.0;
                                    $displayObjScore = ($rawObjScore > 0 || !$isCorrectObj)
                                        ? $rawObjScore
                                        : ($totalQuestions > 0 ? round(100 / $totalQuestions, 2) : 0);
                                @endphp
                                <div class="mt-3">
                                    <span class="text-muted text-sm">Skor Otomatis (Objektif):</span>
                                    <span class="badge {{ $isCorrectObj ? 'badge-success' : 'badge-danger' }} ml-1 px-2 py-1">
                                        {{ number_format($displayObjScore, 2) }} ({{ $isCorrectObj ? 'Benar' : 'Salah' }})
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="card shadow-sm border-0 sticky-bottom" style="position: sticky; bottom: 12px; z-index: 1020;">
                    <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                        <div class="text-sm">
                            <strong>Total Akhir:</strong>
                            <span class="badge badge-primary px-2 py-1 ml-1" style="font-size: 14px;" id="sticky-total-score">
                                {{ number_format($displayTotalScore, 2) }}
                            </span>
                            <span class="badge {{ $displayTotalScore >= $kkm ? 'badge-success' : 'badge-danger' }} ml-1 px-2 py-1" id="sticky-kkm-status">
                                {{ $displayTotalScore >= $kkm ? 'Tuntas (KKM ' . number_format($kkm, 0) . ')' : 'Belum Tuntas (KKM ' . number_format($kkm, 0) . ')' }}
                            </span>
                        </div>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <a href="{{ route($baseRoute . '.show', $attempt->exam_session_id) }}" class="btn btn-light border">
                                Batal
                            </a>
                            <button type="submit" name="next_action" value="list" class="btn btn-primary font-weight-bold px-4">
                                <i class="fas fa-save mr-1"></i> Simpan Hasil Koreksi
                            </button>
                            @if($nextAttemptId)
                                <button type="submit" name="next_action" value="next" class="btn btn-success font-weight-bold px-4">
                                    <i class="fas fa-forward mr-1"></i> Simpan &amp; Lanjut Peserta Berikutnya
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($attempt->exam_session_id)
        <div class="modal fade" id="kkmEditModal" tabindex="-1" role="dialog" aria-labelledby="kkmEditModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
                <div class="modal-content">
                    <form action="{{ route($baseRoute . '.update_kkm', $attempt->exam_session_id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="redirect_attempt_id" value="{{ $attempt->id }}">
                        <div class="modal-header">
                            <h6 class="modal-title font-weight-bold" id="kkmEditModalLabel">Atur KKM Sesi Ini</h6>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group mb-0">
                                <label class="text-sm font-weight-bold">Nilai KKM (0 - 100)</label>
                                <input type="number" name="kkm" min="0" max="100" class="form-control"
                                    value="{{ old('kkm', $attempt->examSession?->kkm) }}"
                                    placeholder="{{ number_format($subjectDefaultKkm, 0) }}">
                                <small class="text-muted d-block mt-1">
                                    Kosongkan untuk mengikuti KKM Mapel ({{ number_format($subjectDefaultKkm, 0) }}).
                                </small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm font-weight-bold">Simpan KKM</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const objectiveScore = {{ (float) $objectiveScore }};
        const kkm = {{ (float) $kkm }};
        const essayInputs = document.querySelectorAll('.essay-score-input');
        const essayBadge = document.getElementById('live-essay-score');
        const totalBadge = document.getElementById('live-total-score');
        const stickyTotalBadge = document.getElementById('sticky-total-score');
        const headerKkmStatus = document.getElementById('header-kkm-status');
        const stickyKkmStatus = document.getElementById('sticky-kkm-status');
        const overLimitWarning = document.getElementById('over-limit-warning');
        const modeButtons = document.querySelectorAll('.mode-toggle-btn');
        const questionCards = document.querySelectorAll('.question-card');
        const defaultMode = {{ $essayCount > 0 ? "'essay'" : "'all'" }};

        function setViewMode(mode) {
            modeButtons.forEach(btn => {
                const isActive = btn.getAttribute('data-mode') === mode;
                if (btn.getAttribute('data-mode') === 'essay') {
                    btn.className = isActive
                        ? 'btn btn-warning font-weight-bold mode-toggle-btn'
                        : 'btn btn-outline-secondary font-weight-bold mode-toggle-btn';
                } else {
                    btn.className = isActive
                        ? 'btn btn-primary font-weight-bold mode-toggle-btn'
                        : 'btn btn-outline-secondary font-weight-bold mode-toggle-btn';
                }
            });

            questionCards.forEach(card => {
                const isEssay = card.getAttribute('data-question-type') === 'essay';
                card.style.display = (mode === 'all' || isEssay) ? 'block' : 'none';
            });
        }

        function refreshPreview() {
            let essayTotal = 0;
            essayInputs.forEach(input => {
                const val = parseFloat(input.value);
                if (!isNaN(val) && val >= 0) {
                    essayTotal += val;
                }
            });

            const total = objectiveScore + essayTotal;
            const isPassed = total >= kkm;
            if (essayBadge) essayBadge.textContent = essayTotal.toFixed(2);
            if (totalBadge) totalBadge.textContent = total.toFixed(2);
            if (stickyTotalBadge) stickyTotalBadge.textContent = total.toFixed(2);
            if (headerKkmStatus) {
                headerKkmStatus.className = 'badge ml-2 px-2 py-1 ' + (isPassed ? 'badge-success' : 'badge-danger');
                headerKkmStatus.textContent = isPassed
                    ? `Tuntas (≥ KKM ${kkm})`
                    : `Belum Tuntas (< KKM ${kkm})`;
            }
            if (stickyKkmStatus) {
                stickyKkmStatus.className = 'badge ml-1 px-2 py-1 ' + (isPassed ? 'badge-success' : 'badge-danger');
                stickyKkmStatus.textContent = isPassed
                    ? `Tuntas (KKM ${kkm})`
                    : `Belum Tuntas (KKM ${kkm})`;
            }
            if (overLimitWarning) {
                overLimitWarning.classList.toggle('d-none', total <= 100.001);
            }
        }

        modeButtons.forEach(btn => {
            btn.addEventListener('click', () => setViewMode(btn.getAttribute('data-mode')));
        });

        essayInputs.forEach(input => input.addEventListener('input', refreshPreview));

        document.querySelectorAll('.preset-score-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const target = document.getElementById(this.getAttribute('data-target'));
                if (target) {
                    target.value = this.getAttribute('data-score');
                    refreshPreview();
                }
            });
        });

        setViewMode(defaultMode);
        refreshPreview();
    });
</script>
@endpush
