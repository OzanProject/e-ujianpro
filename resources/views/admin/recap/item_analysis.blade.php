@extends('layouts.admin.app')

@section('title', 'Analisis Butir Soal')
@section('page_title', 'Analisis Butir Soal')

@push('styles')
<style>
    .analysis-kpi-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        height: 100%;
    }
    .analysis-kpi-label {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .analysis-kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.2;
    }
    .table-analysis th, .table-analysis td {
        vertical-align: middle !important;
        white-space: nowrap;
    }
    .col-fixed {
        position: sticky;
        left: 0;
        background-color: #fff;
        z-index: 1;
        box-shadow: 2px 0 5px rgba(0,0,0,0.05);
    }
    .col-fixed-2 {
        position: sticky;
        left: 50px;
        background-color: #fff;
        z-index: 1;
        box-shadow: 2px 0 5px rgba(0,0,0,0.05);
    }
    .table-analysis thead th {
        background-color: #f8fafc;
        border-bottom: 2px solid #dee2e6;
    }
    .table-analysis thead th.col-fixed,
    .table-analysis thead th.col-fixed-2 {
        z-index: 2;
    }
    .distractor-pill {
        display: inline-block;
        font-size: 0.72rem;
        padding: 2px 7px;
        border-radius: 6px;
        margin: 1px 2px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-weight: 600;
    }
    .distractor-pill.is-key {
        background: #ecfdf5;
        border-color: #6ee7b7;
        color: #065f46;
    }
    .distractor-pill.is-passive {
        background: #fffbeb;
        border-color: #fcd34d;
        color: #92400e;
    }
    .distractor-pill.is-misleading {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #991b1b;
    }
    .bg-soft-success {
        background-color: #ecfdf5 !important;
    }
    .nav-tabs-custom .nav-link {
        font-weight: 600;
        color: #475569;
        border-radius: 10px 10px 0 0;
        padding: 0.75rem 1.25rem;
    }
    .nav-tabs-custom .nav-link.active {
        color: #2563eb;
        border-color: #dee2e6 #dee2e6 #fff;
        background: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="row">
    <!-- Filter Section -->
    <div class="col-md-12 mb-4">
        <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4">
                <form action="{{ route($baseRoute . '.item_analysis') }}" method="GET" id="filterForm">
                    <div class="row align-items-end">
                        <div class="col-lg-5 col-md-12 mb-3 mb-lg-0">
                            <label class="font-weight-bold text-muted mb-2">Pilih Sesi Ujian</label>
                            <select name="exam_session_id" class="form-control select2" required>
                                <option value="">-- Pilih Sesi Ujian --</option>
                                @foreach($examSessions as $session)
                                    <option value="{{ $session->id }}" {{ (int) request('exam_session_id') === (int) $session->id ? 'selected' : '' }}>
                                        {{ $session->subject->name ?? 'Tanpa Mapel' }} (Kelas: {{ $session->target_kelas ?? 'Semua' }}) - {{ $session->title }}
                                        (@tgl_jam(\Carbon\Carbon::parse($session->start_time)))
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-3 col-md-5 mb-3 mb-lg-0">
                            <label class="font-weight-bold text-muted mb-2">Filter Kelas / Rombel</label>
                            <select name="student_group_id" class="form-control" style="height: 45px; border-radius: 10px;">
                                <option value="">Semua Kelas</option>
                                @if($analysis && $analysis['availableGroups']->isNotEmpty())
                                    @foreach($analysis['availableGroups'] as $group)
                                        <option value="{{ $group->id }}" {{ (int) $studentGroupId === (int) $group->id ? 'selected' : '' }}>
                                            {{ $group->name }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-4 mb-3 mb-lg-0">
                            <label class="font-weight-bold text-muted mb-2">Nilai KKM</label>
                            <input type="number" name="kkm" class="form-control" value="{{ $kkm }}" min="0" max="100" step="0.5" style="height: 45px; border-radius: 10px;">
                        </div>

                        <div class="col-lg-2 col-md-3">
                            <button type="submit" class="btn btn-primary w-100 px-3 py-2" style="border-radius: 10px; min-height: 45px;">
                                <i class="fas fa-filter mr-1"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($selectedSession && $analysis)
        @php
            $summary = $analysis['summary'];
            $itemMetrics = $analysis['itemMetrics'];
            $matrixRows = $analysis['matrixRows'];
            $questions = $analysis['questions'];
            $exportParams = array_filter([
                'exam_session_id' => $selectedSession->id,
                'kkm' => $kkm,
                'student_group_id' => $studentGroupId,
            ], fn ($v) => $v !== null && $v !== '');
        @endphp

        <!-- Header Action Bar -->
        <div class="col-12 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                <div>
                    <h5 class="font-weight-bold m-0 text-dark">
                        {{ $selectedSession->subject->name ?? '-' }} — {{ $selectedSession->title }}
                    </h5>
                    <small class="text-muted">
                        {{ $summary['completed_count'] }} peserta selesai dianalisis
                        @if($analysis['upperLowerGroupSize'] > 0)
                            &middot; Kelompok Atas/Bawah: {{ $analysis['upperLowerGroupSize'] }} peserta ({{ $summary['completed_count'] >= 8 ? 'aturan 27%' : 'split-half' }})
                        @endif
                        @if($summary['in_progress_count'] > 0)
                            &middot; <span class="text-warning font-weight-bold">{{ $summary['in_progress_count'] }} peserta masih mengerjakan (dikecualikan dari analisis)</span>
                        @endif
                    </small>
                </div>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <a href="{{ route($baseRoute . '.export_item_analysis', $exportParams) }}" class="btn btn-outline-success">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </a>
                    <a href="{{ route($baseRoute . '.print_item_analysis', $exportParams) }}" target="_blank" class="btn btn-success btn-print-with-date">
                        <i class="fas fa-print mr-1"></i> Cetak Analisis
                    </a>
                </div>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="col-12 mb-4">
            <div class="row">
                <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
                    <div class="analysis-kpi-card p-3">
                        <div class="analysis-kpi-label">Kelulusan KKM ({{ $kkm }})</div>
                        <div class="analysis-kpi-value text-primary mt-1">{{ $summary['pass_rate'] }}%</div>
                        <small class="text-muted d-block mt-1">
                            {{ $summary['passed_count'] }}/{{ $summary['completed_count'] }} tuntas &middot; Rata-rata: <strong>{{ number_format($summary['avg_score'], 2) }}</strong>
                        </small>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
                    <div class="analysis-kpi-card p-3">
                        <div class="analysis-kpi-label">Butir Soal Layak</div>
                        <div class="analysis-kpi-value text-success mt-1">{{ $summary['accepted_count'] }} <small class="text-muted" style="font-size: 0.9rem;">/ {{ $summary['total_questions'] }}</small></div>
                        <small class="text-muted d-block mt-1">Memenuhi daya pembeda &amp; kesukaran baik</small>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 mb-3 mb-sm-0">
                    <div class="analysis-kpi-card p-3">
                        <div class="analysis-kpi-label">Perlu Revisi</div>
                        <div class="analysis-kpi-value text-warning mt-1">{{ $summary['revision_count'] }}</div>
                        <small class="text-muted d-block mt-1">
                            Daya pembeda sedang / pengecoh pasif
                        </small>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="analysis-kpi-card p-3">
                        <div class="analysis-kpi-label">Ditolak / Ganti</div>
                        <div class="analysis-kpi-value text-danger mt-1">{{ $summary['rejected_count'] }}</div>
                        <small class="text-muted d-block mt-1">
                            Mudah: {{ $summary['easy_count'] }} &middot; Sedang: {{ $summary['medium_count'] }} &middot; Sukar: {{ $summary['hard_count'] }}
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs: Kualitas Butir vs Matriks Jawaban -->
        <div class="col-12">
            <ul class="nav nav-tabs nav-tabs-custom" id="analysisTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="quality-tab" data-toggle="tab" href="#tabQuality" role="tab">
                        <i class="fas fa-chart-bar mr-1"></i> Kualitas Butir &amp; Pengecoh ({{ count($itemMetrics) }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="matrix-tab" data-toggle="tab" href="#tabMatrix" role="tab">
                        <i class="fas fa-table mr-1"></i> Matriks Jawaban Siswa ({{ count($matrixRows) }})
                    </a>
                </li>
            </ul>

            <div class="tab-content bg-white border border-top-0 shadow-sm p-0" style="border-radius: 0 0 16px 16px; overflow: hidden;">
                <!-- Tab 1: Item Quality & Distractors -->
                <div class="tab-pane fade show active" id="tabQuality" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">No</th>
                                    <th style="min-width: 240px;">Butir Soal</th>
                                    <th class="text-center">Capaian</th>
                                    <th class="text-center">Tingkat Kesukaran (P)</th>
                                    <th class="text-center">Daya Pembeda (D)</th>
                                    <th style="min-width: 220px;">Distribusi Pengecoh (PG)</th>
                                    <th style="min-width: 190px;">Rekomendasi</th>
                                    <th class="text-center" style="width: 90px;">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($itemMetrics as $item)
                                    @php $q = $item['question']; @endphp
                                    <tr>
                                        <td class="text-center font-weight-bold">{{ $item['number'] }}</td>
                                        <td>
                                            <span class="badge badge-light border mr-1">{{ $item['type_label'] }}</span>
                                            <span class="text-dark">{{ $item['preview_text'] ?: '(Soal berupa gambar/media)' }}</span>
                                        </td>
                                        <td class="text-center">
                                            @if($q->type === 'essay')
                                                <strong>{{ $item['essay_avg_score'] ?? 0 }}</strong>
                                                <small class="text-muted d-block">maks {{ $item['essay_max_score'] ?? 0 }}</small>
                                            @else
                                                <strong>{{ $item['correct_count'] }} / {{ $item['total_attempts'] }}</strong>
                                                <small class="text-muted d-block">{{ $item['difficulty_pct'] !== null ? $item['difficulty_pct'] . '%' : '-' }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="font-weight-bold">{{ $item['difficulty_index'] !== null ? number_format($item['difficulty_index'], 2) : '-' }}</div>
                                            <span class="badge badge-{{ $item['difficulty_badge'] }}">{{ $item['difficulty_label'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            <div class="font-weight-bold">{{ $item['discrimination_index'] !== null ? number_format($item['discrimination_index'], 2) : '-' }}</div>
                                            <span class="badge badge-{{ $item['discrimination_badge'] }}">{{ $item['discrimination_label'] }}</span>
                                        </td>
                                        <td>
                                            @if($q->type === 'multiple_choice' && !empty($item['options_analysis']))
                                                <div class="mb-1">
                                                    @foreach($item['options_analysis'] as $optAnal)
                                                        @php
                                                            $pillClass = $optAnal['is_correct']
                                                                ? 'is-key'
                                                                : ($optAnal['badge'] === 'danger' ? 'is-misleading' : ($optAnal['badge'] === 'warning' ? 'is-passive' : ''));
                                                        @endphp
                                                        <span class="distractor-pill {{ $pillClass }}" title="Atas: {{ $optAnal['upper_count'] }} | Bawah: {{ $optAnal['lower_count'] }} ({{ $optAnal['status'] }})">
                                                            {{ $optAnal['letter'] }}{{ $optAnal['is_correct'] ? '*' : '' }}: {{ $optAnal['pct'] }}%
                                                        </span>
                                                    @endforeach
                                                    @if($item['blank_count'] > 0)
                                                        <span class="distractor-pill">Kosong: {{ $item['blank_count'] }}</span>
                                                    @endif
                                                </div>
                                                <small class="text-{{ $item['distractor_badge'] === 'success' ? 'success' : ($item['distractor_badge'] === 'danger' ? 'danger' : 'muted') }} font-weight-bold">
                                                    {{ $item['distractor_status'] }}
                                                </small>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-{{ $item['recommendation_badge'] }} mb-1">{{ $item['recommendation_label'] }}</span>
                                            <div class="small text-muted" style="line-height: 1.35;">{{ $item['recommendation_note'] }}</div>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalQuestion{{ $q->id }}">
                                                <i class="fas fa-eye"></i> Lihat
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">Paket ujian belum memiliki butir soal.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light border-top small text-muted">
                        <strong>Panduan Kriteria (Teori Tes Klasik):</strong>
                        &bull; <strong>Tingkat Kesukaran (P):</strong> &gt;0.70 Mudah, 0.30–0.70 Sedang (Ideal), &lt;0.30 Sukar.
                        &bull; <strong>Daya Pembeda (D):</strong> &ge;0.40 Sangat Baik, 0.30–0.39 Baik, 0.20–0.29 Cukup, &lt;0.20 Jelek, &lt;0.00 Negatif (Terbalik — cek kunci/redaksi).
                        &bull; <strong>Pengecoh (* = kunci):</strong> Pengecoh pasif jika dipilih 0 siswa (&lt;5% untuk &ge;20 peserta); terbalik jika lebih banyak dipilih kelompok atas.
                    </div>
                </div>

                <!-- Tab 2: Matrix Table -->
                <div class="tab-pane fade" id="tabMatrix" role="tabpanel">
                    <div class="table-responsive" style="max-height: 620px;">
                        <table class="table table-bordered table-hover table-analysis mb-0 text-center">
                            <thead>
                                <tr>
                                    <th class="col-fixed" style="width: 50px;">No</th>
                                    <th class="col-fixed-2 text-left" style="min-width: 240px;">Nama Peserta</th>
                                    @foreach($questions as $index => $question)
                                        <th style="cursor: pointer;" data-toggle="modal" data-target="#modalQuestion{{ $question->id }}" title="Lihat Soal No {{ $index + 1 }}">
                                            <div class="text-primary text-decoration-underline">{{ $index + 1 }}</div>
                                        </th>
                                    @endforeach
                                    <th style="min-width: 75px;">Benar</th>
                                    <th style="min-width: 75px;">Salah</th>
                                    <th style="min-width: 95px;">Nilai Akhir</th>
                                    <th style="min-width: 95px;">Ketuntasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($matrixRows as $row)
                                    <tr>
                                        <td class="col-fixed bg-white">{{ $row['no'] }}</td>
                                        <td class="col-fixed-2 bg-white text-left font-weight-bold text-dark">
                                            <a href="{{ route($baseRoute . '.show_attempt', $row['attempt']->id) }}" class="text-primary text-decoration-underline" title="Lihat detail pengerjaan siswa ini">
                                                {{ $row['student_name'] }}
                                            </a>
                                            <br><small class="text-muted font-weight-normal">{{ $row['group_name'] }}</small>
                                        </td>

                                        @foreach($questions as $question)
                                            @php $cell = $row['cells'][$question->id] ?? null; @endphp
                                            <td>
                                                @if($question->type === 'essay')
                                                    <span class="font-weight-bold {{ ($cell['score'] ?? 0) > 0 ? 'text-success' : 'text-danger' }}">
                                                        {{ $cell['score'] ?? 0 }}
                                                    </span>
                                                @else
                                                    @if($cell && $cell['is_correct'])
                                                        <i class="fas fa-check text-success font-weight-bold"></i>
                                                    @else
                                                        <i class="fas fa-times text-danger font-weight-bold"></i>
                                                    @endif
                                                @endif
                                            </td>
                                        @endforeach

                                        <td class="text-success font-weight-bold">{{ $row['correct_count'] }}</td>
                                        <td class="text-danger font-weight-bold">{{ $row['wrong_count'] }}</td>
                                        <td>
                                            <span class="font-weight-bold text-dark" style="font-size: 1.05em;">{{ number_format($row['final_score'], 2) }}</span>
                                        </td>
                                        <td>
                                            @if($row['passed'])
                                                <span class="badge text-success px-3 py-1 rounded-pill" style="background: #ecfdf5;">Tuntas</span>
                                            @else
                                                <span class="badge text-danger px-3 py-1 rounded-pill" style="background: #fef2f2;">Belum</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($questions) + 6 }}" class="text-center py-5 text-muted">Belum ada peserta yang menyelesaikan ujian.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if(!empty($matrixRows))
                                <tfoot>
                                    <tr class="bg-light">
                                        <td colspan="2" class="col-fixed font-weight-bold text-right" style="z-index: 3;">Tingkat Kesukaran (P):</td>
                                        @foreach($itemMetrics as $item)
                                            <td class="font-weight-bold {{ ($item['difficulty_index'] ?? 0) < 0.30 ? 'text-danger' : 'text-success' }}">
                                                {{ $item['difficulty_pct'] !== null ? $item['difficulty_pct'] . '%' : '-' }}
                                            </td>
                                        @endforeach
                                        <td colspan="4"></td>
                                    </tr>
                                    <tr class="bg-light">
                                        <td colspan="2" class="col-fixed font-weight-bold text-right" style="z-index: 3;">Daya Pembeda (D):</td>
                                        @foreach($itemMetrics as $item)
                                            <td class="font-weight-bold text-{{ $item['discrimination_badge'] }}">
                                                {{ $item['discrimination_index'] !== null ? number_format($item['discrimination_index'], 2) : '-' }}
                                            </td>
                                        @endforeach
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<!-- Modals for Question Preview & Distractor Detail -->
@if($selectedSession && $analysis)
    @foreach($analysis['itemMetrics'] as $item)
        @php $question = $item['question']; @endphp
        <div class="modal fade" id="modalQuestion{{ $question->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 25px rgba(0,0,0,0.12);">
                    <div class="modal-header bg-light" style="border-radius: 12px 12px 0 0;">
                        <h5 class="modal-title font-weight-bold text-dark">
                            <i class="fas fa-search-plus text-primary mr-2"></i>
                            Detail Soal No {{ $item['number'] }}
                            <span class="badge badge-light border ml-2">{{ $item['type_label'] }}</span>
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body p-4 text-left">
                        @if($question->questionGroup)
                            <div class="mb-2">
                                <span class="badge badge-primary px-2 py-1">Grup: {{ $question->questionGroup->name }}</span>
                            </div>
                        @endif

                        @if($question->readingText)
                            <div class="card bg-light border mb-3">
                                <div class="card-header py-2 font-weight-bold small">
                                    <i class="fas fa-book-open mr-1 text-primary"></i>
                                    Bacaan{{ $question->readingText->title ? ': ' . $question->readingText->title : '' }}
                                </div>
                                <div class="card-body py-2 px-3 small" style="max-height: 180px; overflow-y: auto;">
                                    {!! $question->readingText->content !!}
                                </div>
                            </div>
                        @endif

                        <div class="mb-4 text-dark" style="font-size: 1.05rem; line-height: 1.6;">
                            {!! $question->content !!}
                        </div>

                        @if($question->type === 'essay')
                            <div class="alert alert-info border-0">
                                <i class="fas fa-info-circle mr-1"></i>
                                Soal Esai — Rata-rata skor siswa: <strong>{{ $item['essay_avg_score'] ?? 0 }}</strong> dari bobot acuan <strong>{{ $item['essay_max_score'] ?? 0 }}</strong>.
                            </div>
                        @elseif($question->type === 'boolean_grid')
                            <h6 class="font-weight-bold text-muted mb-2 text-uppercase small">Kunci Pernyataan (Benar / Salah)</h6>
                            <table class="table table-sm table-bordered mb-3">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Pernyataan</th>
                                        <th class="text-center" style="width: 110px;">Kunci</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($question->options as $option)
                                        <tr>
                                            <td>{!! $option->content !!}</td>
                                            <td class="text-center">
                                                <span class="badge badge-{{ $option->is_correct ? 'success' : 'danger' }}">
                                                    {{ $option->is_correct ? 'Benar' : 'Salah' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @elseif($question->type === 'matching')
                            <h6 class="font-weight-bold text-muted mb-2 text-uppercase small">Kunci Pasangan Jawaban</h6>
                            <table class="table table-sm table-bordered mb-3">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Premis / Pernyataan</th>
                                        <th>Pasangan Kunci</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($question->matchingPairs() as $option)
                                        <tr>
                                            <td>{!! $option->content !!}</td>
                                            <td class="font-weight-bold text-success">{!! $option->match_content !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @php
                                $distractors = $question->options->filter(fn ($opt) => !$opt->is_correct && trim(strip_tags((string) $opt->match_content)) !== '');
                            @endphp
                            @if($distractors->isNotEmpty())
                                <div class="small text-muted mb-3">
                                    <strong>Opsi Pengecoh:</strong>
                                    {{ $distractors->map(fn ($d) => trim(strip_tags((string) $d->match_content)))->implode(', ') }}
                                </div>
                            @endif
                        @elseif($question->type === 'multiple_choice' && !empty($item['options_analysis']))
                            <h6 class="font-weight-bold text-muted mb-2 text-uppercase small">Kunci &amp; Distribusi Pengecoh</h6>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="text-center" style="width: 45px;">Opsi</th>
                                            <th>Isi Pilihan</th>
                                            <th class="text-center" style="width: 90px;">Dipilih</th>
                                            <th class="text-center" style="width: 110px;">Atas / Bawah</th>
                                            <th class="text-center" style="width: 130px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($item['options_analysis'] as $optAnal)
                                            <tr class="{{ $optAnal['is_correct'] ? 'bg-soft-success' : '' }}">
                                                <td class="text-center font-weight-bold">{{ $optAnal['letter'] }}{{ $optAnal['is_correct'] ? '*' : '' }}</td>
                                                <td>{{ $optAnal['label'] ?: '(Gambar/Media)' }}</td>
                                                <td class="text-center font-weight-bold">{{ $optAnal['count'] }} ({{ $optAnal['pct'] }}%)</td>
                                                <td class="text-center">{{ $optAnal['upper_count'] }} / {{ $optAnal['lower_count'] }}</td>
                                                <td class="text-center">
                                                    <span class="badge badge-{{ $optAnal['badge'] }}">{{ $optAnal['status'] }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <h6 class="font-weight-bold text-muted mb-2 text-uppercase small">Pilihan Jawaban</h6>
                            <ul class="list-group mb-3">
                                @foreach($question->options as $option)
                                    <li class="list-group-item border-0 mb-2 rounded {{ $option->is_correct ? 'bg-soft-success' : 'bg-light' }}" style="{{ $option->is_correct ? 'border-left: 4px solid #10b981 !important;' : 'border-left: 4px solid #cbd5e1 !important;' }}">
                                        <div class="d-flex align-items-start">
                                            <div class="mr-3 mt-1">
                                                @if($option->is_correct)
                                                    <i class="fas fa-check-circle text-success"></i>
                                                @else
                                                    <i class="far fa-circle text-muted"></i>
                                                @endif
                                            </div>
                                            <div>{!! $option->content !!}</div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <!-- Psychometric Summary Strip -->
                        <div class="p-3 rounded bg-light border d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                            <div>
                                <span class="mr-3"><strong>P:</strong> {{ $item['difficulty_index'] !== null ? number_format($item['difficulty_index'], 2) : '-' }} ({{ $item['difficulty_label'] }})</span>
                                <span><strong>D:</strong> {{ $item['discrimination_index'] !== null ? number_format($item['discrimination_index'], 2) : '-' }} ({{ $item['discrimination_label'] }})</span>
                            </div>
                            <span class="badge badge-{{ $item['recommendation_badge'] }} px-2 py-1">{{ $item['recommendation_label'] }}</span>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 bg-light" style="border-radius: 0 0 12px 12px;">
                        <button type="button" class="btn btn-secondary px-4 rounded-pill" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endif
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            theme: 'bootstrap4'
        });

        $('select[name="exam_session_id"]').on('change', function() {
            const groupSelect = $('select[name="student_group_id"]');
            if (groupSelect.length) {
                groupSelect.val('');
            }
        });
    });
</script>
@endpush
