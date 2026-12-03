@extends('layouts.student.app')

@section('page_title', 'Ujian Berlangsung')
@section('exam_focus_mode', '1')

@section('content')
    <style>
        :root {
            --exam-primary: #4F46E5;
            --exam-primary-dark: #4338CA;
            --exam-primary-light: #EEF2FF;
            --exam-success: #10B981;
            --exam-warning: #F59E0B;
            --exam-danger: #EF4444;
            --exam-dark: #1E293B;
            --exam-slate: #334155;
            --exam-gray: #64748B;
            --exam-border: #E2E8F0;
        }

        .exam-container {
            max-width: 1360px;
            margin: 0 auto;
        }

        .exam-topbar {
            background: #FFFFFF;
            border: 1px solid var(--exam-border);
            border-radius: 14px;
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .exam-subject-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--exam-dark);
            margin: 0;
            line-height: 1.3;
        }

        .exam-session-subtitle {
            font-size: 0.8rem;
            color: var(--exam-gray);
            margin: 2px 0 0;
        }

        .exam-topbar-right {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.6rem;
        }

        .save-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            background: #F0FDF4;
            color: #15803D;
            border: 1px solid #BBF7D0;
        }

        .save-status-pill.saving {
            background: #EFF6FF;
            color: #1D4ED8;
            border-color: #BFDBFE;
        }

        .save-status-pill.error {
            background: #FEF2F2;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .timer-badge {
            background: #FFF5F5;
            color: #DC2626;
            font-family: 'Monaco', 'Consolas', monospace;
            font-variant-numeric: tabular-nums;
            font-size: 1.15rem;
            font-weight: 700;
            padding: 0.45rem 0.9rem;
            border-radius: 10px;
            border: 1px solid #FECACA;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            white-space: nowrap;
        }

        .question-card {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            border: 1px solid var(--exam-border);
            overflow: hidden;
            margin-bottom: 1.5rem;
            user-select: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }

        .question-header {
            background: linear-gradient(to right, #F8FAFC, #FFFFFF);
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--exam-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .question-header-left {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.6rem;
        }

        .question-number {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--exam-dark);
        }

        .question-number-highlight {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--exam-primary);
        }

        .question-body {
            padding: 1.5rem;
        }

        .exam-group-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: var(--exam-primary-light);
            color: var(--exam-primary-dark);
            border: 1px solid #C7D2FE;
            padding: 0.4rem 0.85rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .reading-text-card {
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.25rem;
        }

        .reading-text-card-header {
            background: #F1F5F9;
            border-bottom: 1px solid #CBD5E1;
            padding: 0.65rem 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .reading-text-title {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--exam-slate);
            margin: 0;
        }

        .reading-text-hint {
            font-size: 0.76rem;
            color: var(--exam-gray);
            font-weight: 500;
        }

        .reading-text-content {
            padding: 1rem 1.15rem;
            max-height: 22rem;
            overflow-y: auto;
            color: var(--exam-slate);
            line-height: 1.7;
            background: #FFFFFF;
            overflow-wrap: break-word;
            word-break: normal;
        }

        .question-text {
            font-size: 1.08rem;
            line-height: 1.75;
            color: var(--exam-dark);
            margin-bottom: 1.5rem;
            font-weight: 500;
            overflow-wrap: break-word;
            word-break: normal;
        }

        .question-text p:last-child,
        .option-content p:last-child {
            margin-bottom: 0;
        }

        .option-label {
            display: flex;
            align-items: flex-start;
            padding: 0.95rem 1.15rem;
            border: 2px solid var(--exam-border);
            border-radius: 12px;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
            background: #FFFFFF;
            margin-bottom: 0.75rem;
            position: relative;
            width: 100%;
        }

        .option-label:hover {
            border-color: #CBD5E1;
            background-color: #F8FAFC;
        }

        .option-input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .option-input:checked + .option-label {
            border-color: var(--exam-primary);
            background-color: var(--exam-primary-light);
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.12);
        }

        .option-indicator {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: 2px solid #CBD5E1;
            margin-right: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.15s ease;
            background: #FFFFFF;
            margin-top: 0.12rem;
        }

        .option-input:checked + .option-label .option-indicator {
            border-color: var(--exam-primary);
            background: var(--exam-primary);
        }

        .option-indicator::after {
            content: '';
            width: 8px;
            height: 8px;
            background: #FFFFFF;
            border-radius: 50%;
            transform: scale(0);
            transition: transform 0.15s ease;
        }

        .option-input:checked + .option-label .option-indicator::after {
            transform: scale(1);
        }

        .option-checkbox-indicator {
            border-radius: 6px !important;
        }

        .option-checkbox-indicator::after {
            border-radius: 2px !important;
        }

        .option-content {
            font-size: 0.98rem;
            color: var(--exam-slate);
            font-weight: 500;
            line-height: 1.6;
            width: 100%;
            overflow-wrap: break-word;
            word-break: normal;
        }

        .matching-hint-box {
            background: var(--exam-primary-light);
            border: 1px solid #C7D2FE;
            color: var(--exam-primary-dark);
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            font-size: 0.86rem;
            font-weight: 500;
            margin-bottom: 0.9rem;
        }

        .question-footer {
            background: #F8FAFC;
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--exam-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .btn-action {
            padding: 0.65rem 1.25rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.15s ease;
            font-size: 0.85rem;
            letter-spacing: 0.02em;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-prev {
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            color: var(--exam-slate);
        }

        .btn-prev:hover:not(:disabled) {
            background: #F1F5F9;
            color: var(--exam-dark);
        }

        .btn-prev:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .btn-next {
            background: linear-gradient(135deg, #4F46E5 0%, #4338CA 100%);
            color: #FFFFFF;
            border: none;
            box-shadow: 0 3px 8px rgba(79, 70, 229, 0.25);
        }

        .btn-next:hover {
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(79, 70, 229, 0.32);
        }

        .custom-checkbox-styled {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            padding: 0.5rem 0.9rem;
            border-radius: 10px;
            border: 1px solid #FDE68A;
            background: #FFFBEB;
            color: #B45309;
            font-weight: 600;
            font-size: 0.88rem;
            transition: background 0.15s ease;
            margin-bottom: 0;
        }

        .custom-checkbox-styled:hover {
            background: #FEF3C7;
        }

        .custom-checkbox-styled input {
            width: 1.15em;
            height: 1.15em;
            accent-color: var(--exam-warning);
            margin: 0;
        }

        .nav-card {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            border: 1px solid var(--exam-border);
            position: sticky;
            top: 16px;
            overflow: hidden;
        }

        .nav-card-header {
            background: #FFFFFF;
            border-bottom: 1px solid var(--exam-border);
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.5rem;
            padding: 1rem 1.25rem;
            max-height: 310px;
            overflow-y: auto;
        }

        .nav-item-btn {
            width: 100%;
            min-height: 40px;
            border-radius: 8px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: var(--exam-slate);
            font-weight: 700;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
            cursor: pointer;
            padding: 0;
        }

        .nav-item-btn:hover {
            background: #F1F5F9;
            color: var(--exam-dark);
        }

        .nav-item-btn.answered {
            background: var(--exam-primary);
            color: #FFFFFF;
            border-color: var(--exam-primary);
        }

        .nav-item-btn.doubtful {
            background: var(--exam-warning);
            color: #FFFFFF;
            border-color: var(--exam-warning);
        }

        .nav-item-btn.active {
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.35);
            border-width: 2px;
            border-color: #1E1B4B;
            transform: scale(1.03);
        }

        .nav-item-btn.active:not(.answered):not(.doubtful) {
            background: var(--exam-primary-light);
            color: var(--exam-primary-dark);
            border-color: var(--exam-primary);
        }

        .nav-card-footer {
            padding: 1rem 1.25rem;
            background: #F8FAFC;
            border-top: 1px solid var(--exam-border);
        }

        .progress-summary-box {
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            border-radius: 10px;
            padding: 0.65rem 0.85rem;
            margin-bottom: 0.85rem;
        }

        .btn-finish {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #FFFFFF;
            border: none;
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.92rem;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.25);
            transition: all 0.15s ease;
        }

        .btn-finish:hover {
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(16, 185, 129, 0.35);
        }

        .legend-row {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.85rem;
            margin-top: 0.85rem;
            font-size: 0.78rem;
            color: var(--exam-gray);
        }

        .legend-item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 3px;
            display: inline-block;
            flex-shrink: 0;
        }

        .legend-dot-empty {
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
        }

        .legend-dot-answered {
            background: var(--exam-primary);
        }

        .legend-dot-doubtful {
            background: var(--exam-warning);
        }

        .question-text img,
        .reading-text-card img,
        .option-content img,
        .boolean-content img {
            max-width: 100% !important;
            height: auto !important;
            border-radius: 8px;
            margin: 8px 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            display: block;
        }

        .question-text table,
        .reading-text-card table,
        .option-content table,
        .boolean-content table {
            width: 100% !important;
            display: block;
            overflow-x: auto;
            border-collapse: collapse;
        }

        .bg-soft-success {
            background-color: #ECFDF5;
        }

        .bg-soft-danger {
            background-color: #FEF2F2;
        }

        @media (max-width: 991.98px) {
            .nav-card {
                position: static;
                margin-top: 0.5rem;
            }

            .nav-grid {
                grid-template-columns: repeat(auto-fill, minmax(44px, 1fr));
                max-height: 240px;
            }
        }

        @media (max-width: 575.98px) {
            .exam-topbar {
                padding: 0.65rem 0.9rem;
            }

            .question-header {
                padding: 0.85rem 1rem;
            }

            .question-body {
                padding: 1rem;
            }

            .question-footer {
                padding: 0.85rem 1rem;
            }

            .question-footer .btn-action {
                flex: 1 1 44%;
                padding: 0.6rem 0.75rem;
                font-size: 0.8rem;
            }

            .question-footer .custom-checkbox-styled {
                order: -1;
                width: 100%;
                justify-content: center;
            }

            .timer-badge {
                font-size: 0.98rem;
                padding: 0.35rem 0.7rem;
            }
        }
    </style>

    <div class="exam-container">
        <!-- Top Exam Bar -->
        <div class="exam-topbar">
            <div>
                <h5 class="exam-subject-title">
                    <i class="fas fa-book text-primary mr-1"></i>
                    {{ $session->subject->name ?? 'Ujian Berlangsung' }}
                </h5>
                <p class="exam-session-subtitle">{{ $session->title }}</p>
            </div>
            <div class="exam-topbar-right">
                <span id="save-status-badge" class="save-status-pill">
                    <i class="fas fa-check-circle"></i> Tersimpan otomatis
                </span>
                <a href="#nav-panel" class="btn btn-sm btn-outline-secondary d-lg-none" style="border-radius: 8px; padding: 0.35rem 0.65rem;">
                    <i class="fas fa-th mr-1"></i> Nomor Soal
                </a>
                <div class="timer-badge" aria-label="Sisa Waktu Ujian">
                    <i class="fas fa-stopwatch"></i>
                    <span id="timer-display">00:00:00</span>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 col-xl-9">
                <div class="question-card notranslate" translate="no">
                    <div class="question-header">
                        <div class="question-header-left">
                            <div class="question-number">
                                Soal No. <span id="current-number" class="question-number-highlight">1</span>
                                <span class="text-muted small font-weight-normal">/ {{ count($questions) }}</span>
                            </div>
                        </div>
                        <span class="badge badge-light border text-muted px-2 py-1">
                            Kerjakan dengan jujur &amp; teliti
                        </span>
                    </div>

                    <div class="question-body">
                        @forelse($questions as $index => $question)
                            @php
                                $savedAnswer = $savedAnswers->get($question->id);
                            @endphp

                            <div class="question-block" id="question-{{ $index + 1 }}"
                                style="display: {{ $index == 0 ? 'block' : 'none' }}">
                                @if($question->questionGroup)
                                    <div class="mb-3">
                                        <span class="exam-group-badge">
                                            <i class="fas fa-layer-group"></i>
                                            Grup: <strong>{{ $question->questionGroup->name }}</strong>
                                        </span>
                                    </div>
                                @endif

                                @if($question->readingText)
                                    <div class="reading-text-card">
                                        <div class="reading-text-card-header">
                                            <h6 class="reading-text-title">
                                                <i class="fas fa-book-open mr-1 text-primary"></i>
                                                Petunjuk / Bacaan
                                                @if($question->readingText->title)
                                                    <span class="text-muted">: {{ $question->readingText->title }}</span>
                                                @endif
                                            </h6>
                                            <span class="reading-text-hint">Baca stimulus dengan teliti</span>
                                        </div>
                                        <div class="reading-text-content">
                                            {!! $question->readingText->content !!}
                                        </div>
                                    </div>
                                @endif

                                <div class="question-text">
                                    {!! $question->content !!}
                                </div>

                                <div class="answer-section">
                                    @if($question->type == 'essay')
                                        <div class="form-group mb-0">
                                            <label class="font-weight-bold mb-2">Jawaban Esai Anda:</label>
                                            <textarea class="form-control essay-input" id="essay-{{ $question->id }}" rows="6"
                                                placeholder="Tulis jawaban Anda di sini..." data-question-id="{{ $question->id }}"
                                                data-index="{{ $index + 1 }}">{{ $savedAnswer ? $savedAnswer->answer_text : '' }}</textarea>
                                            <small class="text-muted mt-2 d-block">
                                                <i class="fas fa-info-circle mr-1"></i>
                                                Jawaban akan tersimpan otomatis saat Anda mengetik.
                                            </small>
                                        </div>
                                    @elseif($question->type == 'multiple_choice_complex')
                                        @php
                                            $savedArr = $savedAnswer && $savedAnswer->answer_text ? json_decode($savedAnswer->answer_text, true) : [];
                                            if (!is_array($savedArr)) {
                                                $savedArr = [];
                                            }
                                            $savedArr = array_map('strval', $savedArr);
                                        @endphp
                                        <div class="options-group">
                                            @foreach($question->options as $option)
                                                <div>
                                                    <input class="option-input answer-complex" type="checkbox"
                                                        id="opt-{{ $question->id }}-{{ $option->id }}"
                                                        name="question_{{ $question->id }}[]" value="{{ $option->id }}"
                                                        data-question-id="{{ $question->id }}" data-index="{{ $index + 1 }}" {{ in_array((string) $option->id, $savedArr, true) ? 'checked' : '' }}>
                                                    <label for="opt-{{ $question->id }}-{{ $option->id }}" class="option-label">
                                                        <div class="option-indicator option-checkbox-indicator"></div>
                                                        <div class="option-content">{!! $option->content !!}</div>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif($question->type == 'boolean_grid')
                                        @php
                                            $savedGrid = $savedAnswer && $savedAnswer->answer_text ? json_decode($savedAnswer->answer_text, true) : [];
                                            if (!is_array($savedGrid)) {
                                                $savedGrid = [];
                                            }
                                        @endphp
                                        <div class="options-group">
                                            <div class="table-responsive bg-white rounded border shadow-sm">
                                                <table class="table table-borderless mb-0">
                                                    <thead class="bg-light border-bottom">
                                                        <tr>
                                                            <th class="py-3 px-3 font-weight-bold text-dark">Pernyataan</th>
                                                            <th class="py-3 px-3 text-center" style="width: 90px;">Benar</th>
                                                            <th class="py-3 px-3 text-center" style="width: 90px;">Salah</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($question->options as $option)
                                                            @php
                                                                $ansGrid = array_key_exists($option->id, $savedGrid) ? (string) $savedGrid[$option->id] : null;
                                                            @endphp
                                                            <tr class="border-bottom">
                                                                <td class="py-3 px-3 align-middle boolean-content">
                                                                    {!! $option->content !!}
                                                                </td>
                                                                <td class="py-3 px-3 align-middle text-center bg-soft-success">
                                                                    <div class="custom-control custom-radio">
                                                                        <input type="radio"
                                                                            name="grid_{{ $question->id }}_{{ $option->id }}"
                                                                            id="grid-b-{{ $option->id }}" value="1"
                                                                            class="custom-control-input answer-grid"
                                                                            data-question-id="{{ $question->id }}"
                                                                            data-option-id="{{ $option->id }}"
                                                                            data-index="{{ $index + 1 }}" {{ $ansGrid === '1' ? 'checked' : '' }}>
                                                                        <label class="custom-control-label"
                                                                            for="grid-b-{{ $option->id }}"></label>
                                                                    </div>
                                                                </td>
                                                                <td class="py-3 px-3 align-middle text-center bg-soft-danger">
                                                                    <div class="custom-control custom-radio">
                                                                        <input type="radio"
                                                                            name="grid_{{ $question->id }}_{{ $option->id }}"
                                                                            id="grid-s-{{ $option->id }}" value="0"
                                                                            class="custom-control-input answer-grid"
                                                                            data-question-id="{{ $question->id }}"
                                                                            data-option-id="{{ $option->id }}"
                                                                            data-index="{{ $index + 1 }}" {{ $ansGrid === '0' ? 'checked' : '' }}>
                                                                        <label class="custom-control-label"
                                                                            for="grid-s-{{ $option->id }}"></label>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @elseif($question->type == 'matching')
                                        @php
                                            $savedMatching = $savedAnswer && $savedAnswer->answer_text ? json_decode($savedAnswer->answer_text, true) : [];
                                            if (!is_array($savedMatching)) {
                                                $savedMatching = [];
                                            }
                                            $pairOptions = $question->matchingPairs();

                                            // Deterministic shuffle per attempt & question so refresh preserves option order
                                            $rightChoices = $question->options->filter(function ($opt) {
                                                return trim(strip_tags((string) $opt->match_content)) !== '';
                                            })->sortBy(function ($opt) use ($attempt, $question) {
                                                return crc32($attempt->id . '-' . $question->id . '-' . $opt->id);
                                            })->values();
                                        @endphp
                                        <div class="options-group">
                                            <div class="matching-hint-box">
                                                <i class="fas fa-exchange-alt mr-1"></i> Pilih pasangan yang paling tepat di sebelah kanan untuk setiap pernyataan di sebelah kiri.
                                            </div>
                                            <div class="table-responsive bg-white rounded border shadow-sm">
                                                <table class="table table-borderless mb-0">
                                                    <thead class="bg-light border-bottom">
                                                        <tr>
                                                            <th class="py-3 px-3 font-weight-bold text-dark" style="width: 50%;">Premis / Pernyataan</th>
                                                            <th class="py-3 px-3 font-weight-bold text-dark" style="width: 50%;">Pasangan Jawaban</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($pairOptions as $option)
                                                            @php
                                                                $selectedMatchId = array_key_exists($option->id, $savedMatching) ? (string) $savedMatching[$option->id] : '';
                                                            @endphp
                                                            <tr class="border-bottom">
                                                                <td class="py-3 px-3 align-middle">
                                                                    {!! $option->content !!}
                                                                </td>
                                                                <td class="py-3 px-3 align-middle">
                                                                    <select class="form-control answer-matching"
                                                                        data-question-id="{{ $question->id }}"
                                                                        data-option-id="{{ $option->id }}"
                                                                        data-index="{{ $index + 1 }}">
                                                                        <option value="">-- Pilih Pasangan --</option>
                                                                        @foreach($rightChoices as $choice)
                                                                            <option value="{{ $choice->id }}" {{ $selectedMatchId === (string) $choice->id ? 'selected' : '' }}>
                                                                                {{ trim(strip_tags((string) $choice->match_content)) }}
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @else
                                        {{-- multiple_choice --}}
                                        <div class="options-group">
                                            @foreach($question->options as $option)
                                                <div>
                                                    <input class="option-input answer-option" type="radio"
                                                        id="opt-{{ $question->id }}-{{ $option->id }}"
                                                        name="question_{{ $question->id }}" value="{{ $option->id }}"
                                                        data-question-id="{{ $question->id }}" data-index="{{ $index + 1 }}" {{ $savedAnswer && (string) $savedAnswer->question_option_id === (string) $option->id ? 'checked' : '' }}>
                                                    <label for="opt-{{ $question->id }}-{{ $option->id }}" class="option-label">
                                                        <div class="option-indicator"></div>
                                                        <div class="option-content">{!! $option->content !!}</div>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-warning mb-0">
                                Belum ada soal yang tersedia untuk sesi ujian ini.
                            </div>
                        @endforelse
                    </div>

                    <div class="question-footer">
                        <button class="btn btn-action btn-prev" id="prev-btn"
                            onclick="changeQuestion(window.currentQuestion - 1)" disabled>
                            <i class="fas fa-arrow-left mr-2"></i> Sebelumnya
                        </button>

                        <label class="custom-checkbox-styled">
                            <input type="checkbox" id="ragu-check">
                            <span>Ragu-ragu</span>
                        </label>

                        <button class="btn btn-action btn-next" id="next-btn"
                            onclick="changeQuestion(window.currentQuestion + 1)">
                            Selanjutnya <i class="fas fa-arrow-right ml-2"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-xl-3" id="nav-panel">
                <div class="nav-card">
                    <div class="nav-card-header">
                        <div>
                            <h5 class="font-weight-bold mb-0 text-dark" style="font-size: 1rem;">Navigasi Soal</h5>
                            <p class="text-muted mb-0" style="font-size: 0.78rem;">Klik nomor untuk pindah soal</p>
                        </div>
                        <span class="badge badge-light border">{{ count($questions) }} Soal</span>
                    </div>

                    <div class="nav-grid">
                        @foreach($questions as $index => $question)
                            @php
                                $ans = $savedAnswers->get($question->id);
                                $isAnswered = $ans && $ans->hasSubstantiveAnswer($question->type);
                                $isDoubtful = $ans && $ans->is_doubtful;
                                $statusClasses = trim(($isAnswered ? 'answered ' : '') . ($isDoubtful ? 'doubtful' : ''));
                            @endphp
                            <button type="button" class="nav-item-btn {{ $statusClasses }}" id="nav-{{ $index + 1 }}"
                                onclick="goToQuestion({{ $index + 1 }})">
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>

                    <div class="nav-card-footer">
                        <!-- Progress Summary -->
                        <div class="progress-summary-box">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted font-weight-bold" style="font-size: 0.78rem;">Terjawab</span>
                                <span class="font-weight-bold" style="color: #059669; font-size: 0.88rem;">
                                    <span id="answered-count">0</span> / {{ count($questions) }}
                                </span>
                            </div>
                            <div class="progress mt-1" style="height: 6px; border-radius: 10px;">
                                <div id="answer-progress" class="progress-bar bg-success" role="progressbar" style="width: 0%; border-radius: 10px;"></div>
                            </div>
                            <div id="unfinished-hint" class="mt-2" style="font-size: 0.75rem; color: #B45309; font-weight: 600; display: none;"></div>
                        </div>

                        <button type="button" class="btn btn-finish" id="btn-finish-exam" onclick="finishExam()">
                            <i class="fas fa-paper-plane mr-2"></i> Selesai &amp; Kumpulkan
                        </button>

                        <div class="legend-row">
                            <div class="legend-item">
                                <span class="legend-dot legend-dot-empty"></span> Belum
                            </div>
                            <div class="legend-item">
                                <span class="legend-dot legend-dot-answered"></span> Sudah
                            </div>
                            <div class="legend-item">
                                <span class="legend-dot legend-dot-doubtful"></span> Ragu
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="finish-form" action="#" method="POST" style="display: none;">
        @csrf
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            window.currentQuestion = 1;
            const totalQuestions = {{ count($questions) }};
            let remainingSeconds = {{ $remainingSeconds }};

            let examTimerInterval = null;
            const saveBadge = document.getElementById('save-status-badge');

            function setSaveStatus(state, text) {
                if (!saveBadge) return;
                saveBadge.classList.remove('saving', 'error');
                if (state === 'saving') {
                    saveBadge.classList.add('saving');
                    saveBadge.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + text;
                } else if (state === 'error') {
                    saveBadge.classList.add('error');
                    saveBadge.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + text;
                } else {
                    saveBadge.innerHTML = '<i class="fas fa-check-circle"></i> ' + text;
                }
            }

            function startTimer() {
                const display = document.getElementById('timer-display');
                examTimerInterval = setInterval(function () {
                    if (remainingSeconds > 0) remainingSeconds--;

                    if (remainingSeconds <= 0) {
                        clearInterval(examTimerInterval);
                        display.textContent = "00:00:00";
                        display.classList.add('text-danger');

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Waktu Habis!',
                                text: 'Waktu pengerjaan ujian Anda telah habis. Jawaban otomatis dikumpulkan.',
                                icon: 'info',
                                allowOutsideClick: false,
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true
                            }).then(() => forceFinishExam());
                        } else {
                            alert('Waktu Habis! Jawaban dikumpulkan otomatis.');
                            forceFinishExam();
                        }
                        return;
                    }

                    const hours = Math.floor(remainingSeconds / 3600);
                    const minutes = Math.floor((remainingSeconds % 3600) / 60);
                    const seconds = Math.floor(remainingSeconds % 60);

                    display.textContent =
                        String(hours).padStart(2, '0') + ':' +
                        String(minutes).padStart(2, '0') + ':' +
                        String(seconds).padStart(2, '0');

                    // Highlight warning when under 5 minutes
                    if (remainingSeconds <= 300) {
                        display.style.color = '#DC2626';
                    }
                }, 1000);
            }

            startTimer();

            const pendingSaves = new Set();
            let pendingEssaySave = null;

            function isQuestionAnswered(index) {
                const block = document.getElementById('question-' + index);
                if (!block) return false;

                const singleOptions = block.querySelectorAll('input.answer-option');
                if (singleOptions.length > 0) {
                    return block.querySelectorAll('input.answer-option:checked').length > 0;
                }

                const complexOptions = block.querySelectorAll('input.answer-complex');
                if (complexOptions.length > 0) {
                    return block.querySelectorAll('input.answer-complex:checked').length > 0;
                }

                const gridOptions = block.querySelectorAll('input.answer-grid');
                if (gridOptions.length > 0) {
                    const optionIds = new Set(Array.from(gridOptions).map(r => r.getAttribute('data-option-id')));
                    const checked = block.querySelectorAll('input.answer-grid:checked').length;
                    return optionIds.size > 0 && checked >= optionIds.size;
                }

                const matchingSelects = block.querySelectorAll('select.answer-matching');
                if (matchingSelects.length > 0) {
                    const filled = Array.from(matchingSelects).filter(sel => sel.value !== '').length;
                    return filled >= matchingSelects.length;
                }

                const essayInput = block.querySelector('textarea.essay-input');
                if (essayInput) {
                    return essayInput.value.trim().length > 0;
                }

                return false;
            }

            // Live answer progress tracker
            function updateAnswerProgress() {
                let answered = 0;
                for (let i = 1; i <= totalQuestions; i++) {
                    const navBtn = document.getElementById('nav-' + i);
                    const done = isQuestionAnswered(i);
                    if (navBtn) {
                        navBtn.classList.toggle('answered', done);
                    }
                    if (done) {
                        answered++;
                    }
                }

                const unansweredCount = Math.max(0, totalQuestions - answered);
                const pct = totalQuestions > 0 ? Math.round((answered / totalQuestions) * 100) : 0;
                const countEl = document.getElementById('answered-count');
                const barEl = document.getElementById('answer-progress');
                const hintEl = document.getElementById('unfinished-hint');
                if (countEl) countEl.textContent = answered;
                if (barEl) barEl.style.width = pct + '%';

                if (barEl) {
                    if (pct === 100) barEl.className = 'progress-bar bg-success';
                    else if (pct >= 50) barEl.className = 'progress-bar bg-primary';
                    else barEl.className = 'progress-bar bg-warning';
                }

                if (hintEl) {
                    if (unansweredCount > 0) {
                        hintEl.style.display = 'block';
                        hintEl.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i> Masih ada ' + unansweredCount + ' soal belum diisi';
                    } else {
                        hintEl.style.display = 'none';
                        hintEl.textContent = '';
                    }
                }
            }

            updateAnswerProgress();

            window.changeQuestion = function (n) {
                goToQuestion(n);
            };

            window.goToQuestion = function (n) {
                if (n < 1 || n > totalQuestions) return;

                const oldBlock = document.getElementById('question-' + window.currentQuestion);
                const oldNav = document.getElementById('nav-' + window.currentQuestion);
                if (oldBlock) oldBlock.style.display = 'none';
                if (oldNav) oldNav.classList.remove('active');

                window.currentQuestion = n;

                const newBlock = document.getElementById('question-' + window.currentQuestion);
                const newNav = document.getElementById('nav-' + window.currentQuestion);
                if (newBlock) newBlock.style.display = 'block';
                if (newNav) newNav.classList.add('active');

                document.getElementById('current-number').textContent = window.currentQuestion;
                document.getElementById('prev-btn').disabled = (window.currentQuestion === 1);

                const nextBtn = document.getElementById('next-btn');
                nextBtn.style.display = window.currentQuestion === totalQuestions ? 'none' : 'inline-flex';
                nextBtn.onclick = function () { changeQuestion(window.currentQuestion + 1); };
                document.getElementById('prev-btn').onclick = function () { changeQuestion(window.currentQuestion - 1); };

                const navBtn = document.getElementById('nav-' + window.currentQuestion);
                document.getElementById('ragu-check').checked = navBtn ? navBtn.classList.contains('doubtful') : false;

                window.scrollTo({ top: 0, behavior: 'smooth' });
            };

            if (document.getElementById('nav-1')) {
                document.getElementById('nav-1').classList.add('active');
            }

            if (totalQuestions <= 1 && document.getElementById('next-btn')) {
                document.getElementById('next-btn').style.display = 'none';
            }

            function saveAnswer(questionId, answer, type) {
                const url = '{{ request()->route("subdomain") ? route("institution.student.exam.store_answer", request()->route("subdomain")) : route("student.exam.store_answer") }}';
                const payload = {
                    exam_session_id: '{{ $session->id }}',
                    question_id: questionId,
                    type: type
                };

                if (type === 'multiple_choice') {
                    payload.option_id = answer;
                } else if (type === 'multiple_choice_complex' || type === 'boolean_grid' || type === 'matching') {
                    payload.complex_answer = answer;
                } else {
                    payload.essay_answer = answer;
                }

                setSaveStatus('saving', 'Menyimpan...');

                const req = fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(payload)
                })
                    .then(res => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then(() => {
                        setSaveStatus('saved', 'Tersimpan otomatis');
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        setSaveStatus('error', 'Gagal menyimpan, cek koneksi');
                    })
                    .finally(() => {
                        pendingSaves.delete(req);
                    });

                pendingSaves.add(req);
                return req;
            }

            function flushPendingSaves() {
                if (pendingEssaySave) {
                    clearTimeout(pendingEssaySave.timer);
                    saveAnswer(pendingEssaySave.questionId, pendingEssaySave.inputEl.value, 'essay');
                    pendingEssaySave = null;
                }

                if (pendingSaves.size === 0) {
                    return Promise.resolve();
                }

                return Promise.allSettled(Array.from(pendingSaves));
            }

            document.querySelectorAll('.answer-option').forEach(item => {
                item.addEventListener('change', event => {
                    const questionId = event.target.getAttribute('data-question-id');
                    const optionId = event.target.value;
                    saveAnswer(questionId, optionId, 'multiple_choice');
                    updateAnswerProgress();
                });
            });

            document.querySelectorAll('.answer-complex').forEach(item => {
                item.addEventListener('change', event => {
                    const questionId = event.target.getAttribute('data-question-id');
                    const checkedBoxes = document.querySelectorAll(`input.answer-complex[data-question-id="${questionId}"]:checked`);
                    const selected = Array.from(checkedBoxes).map(cb => cb.value);
                    saveAnswer(questionId, selected, 'multiple_choice_complex');
                    updateAnswerProgress();
                });
            });

            document.querySelectorAll('.answer-grid').forEach(item => {
                item.addEventListener('change', event => {
                    const questionId = event.target.getAttribute('data-question-id');
                    const radios = document.querySelectorAll(`input.answer-grid[data-question-id="${questionId}"]:checked`);
                    const gridAnswers = {};
                    radios.forEach(radio => {
                        gridAnswers[radio.getAttribute('data-option-id')] = radio.value;
                    });
                    saveAnswer(questionId, gridAnswers, 'boolean_grid');
                    updateAnswerProgress();
                });
            });

            document.querySelectorAll('.answer-matching').forEach(item => {
                item.addEventListener('change', event => {
                    const questionId = event.target.getAttribute('data-question-id');
                    const selects = document.querySelectorAll(`select.answer-matching[data-question-id="${questionId}"]`);
                    const matchingAnswers = {};
                    selects.forEach(sel => {
                        if (sel.value !== '') {
                            matchingAnswers[sel.getAttribute('data-option-id')] = sel.value;
                        }
                    });
                    saveAnswer(questionId, matchingAnswers, 'matching');
                    updateAnswerProgress();
                });
            });

            document.querySelectorAll('.essay-input').forEach(item => {
                item.addEventListener('input', event => {
                    const inputEl = event.target;
                    const questionId = inputEl.getAttribute('data-question-id');
                    if (pendingEssaySave && pendingEssaySave.questionId !== questionId) {
                        clearTimeout(pendingEssaySave.timer);
                        saveAnswer(pendingEssaySave.questionId, pendingEssaySave.inputEl.value, 'essay');
                    } else if (pendingEssaySave) {
                        clearTimeout(pendingEssaySave.timer);
                    }
                    const timer = setTimeout(() => {
                        pendingEssaySave = null;
                        saveAnswer(questionId, inputEl.value, 'essay');
                    }, 1000);
                    pendingEssaySave = { timer, questionId, inputEl };
                    updateAnswerProgress();
                });
            });

            const raguCheck = document.getElementById('ragu-check');
            raguCheck.addEventListener('change', function () {
                const navBtn = document.getElementById('nav-' + window.currentQuestion);
                const questionBlock = document.getElementById('question-' + window.currentQuestion);
                const firstInput = questionBlock ? questionBlock.querySelector('[data-question-id]') : null;
                if (!firstInput) return;

                const questionId = firstInput.getAttribute('data-question-id');
                if (navBtn) {
                    this.checked ? navBtn.classList.add('doubtful') : navBtn.classList.remove('doubtful');
                }
                updateAnswerProgress();

                const url = '{{ request()->route("subdomain") ? route("institution.student.exam.store_answer", request()->route("subdomain")) : route("student.exam.store_answer") }}';
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        exam_session_id: '{{ $session->id }}',
                        question_id: questionId,
                        is_doubtful: this.checked
                    })
                }).catch(err => console.error('Error saving doubtful state:', err));
            });

            window.jumpFromModal = function (questionNo) {
                if (typeof Swal !== 'undefined') {
                    Swal.close();
                }
                goToQuestion(questionNo);
            };

            window.finishExam = async function () {
                updateAnswerProgress();

                const unanswered = [];
                const doubtful = [];

                for (let i = 1; i <= totalQuestions; i++) {
                    const navBtn = document.getElementById('nav-' + i);
                    if (!isQuestionAnswered(i)) {
                        unanswered.push(i);
                    }
                    if (navBtn && navBtn.classList.contains('doubtful')) {
                        doubtful.push(i);
                    }
                }

                const answeredCount = totalQuestions - unanswered.length;
                const pct = totalQuestions > 0 ? Math.round((answeredCount / totalQuestions) * 100) : 0;

                if (typeof Swal === 'undefined') {
                    if (unanswered.length > 0) {
                        alert(`Belum bisa mengumpulkan jawaban!\n\nMasih ada ${unanswered.length} soal yang belum diisi:\nNomor: ${unanswered.join(', ')}\n\nSilakan lengkapi terlebih dahulu.`);
                        goToQuestion(unanswered[0]);
                        return;
                    }

                    let msg = `Semua ${totalQuestions} soal sudah diisi.\n`;
                    if (doubtful.length > 0) msg += `Catatan ragu-ragu: soal nomor ${doubtful.join(', ')}\n`;
                    msg += '\nYakin ingin mengumpulkan jawaban?';
                    if (confirm(msg)) {
                        await flushPendingSaves();
                        forceFinishExam();
                    }
                    return;
                }

                const buildNumberChips = (nums, bg, border, color) => nums.map(num =>
                    `<button type="button" onclick="jumpFromModal(${num})" style="display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:30px; padding:0 8px; margin:2px; border-radius:6px; border:1px solid ${border}; background:${bg}; color:${color}; font-weight:700; font-size:0.8rem; cursor:pointer;">No. ${num}</button>`
                ).join('');

                let auditHtml = `
                    <div style="text-align:left; font-size:0.9rem;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="font-weight-bold">Progress Pengerjaan</span>
                            <span class="font-weight-bold" style="color:${pct === 100 ? '#059669' : '#D97706'};">${pct}%</span>
                        </div>
                        <div class="progress mb-3" style="height:8px; border-radius:8px;">
                            <div class="progress-bar ${pct===100 ? 'bg-success' : pct>=50 ? 'bg-primary' : 'bg-warning'}" style="width:${pct}%;"></div>
                        </div>
                        <div class="d-flex mb-3" style="gap:8px; flex-wrap:wrap;">
                            <div class="flex-fill p-2 rounded text-center" style="background:#F0FDF4; border:1px solid #BBF7D0;">
                                <div style="font-size:1.4rem; font-weight:800; color:#059669;">${answeredCount}</div>
                                <div style="font-size:0.72rem; color:#6B7280;">Terjawab</div>
                            </div>
                            <div class="flex-fill p-2 rounded text-center" style="background:#FFFBEB; border:1px solid #FDE68A;">
                                <div style="font-size:1.4rem; font-weight:800; color:#D97706;">${doubtful.length}</div>
                                <div style="font-size:0.72rem; color:#6B7280;">Ragu-ragu</div>
                            </div>
                            <div class="flex-fill p-2 rounded text-center" style="background:#FFF1F2; border:1px solid #FECDD3;">
                                <div style="font-size:1.4rem; font-weight:800; color:#DC2626;">${unanswered.length}</div>
                                <div style="font-size:0.72rem; color:#6B7280;">Belum Diisi</div>
                            </div>
                        </div>`;

                if (unanswered.length > 0) {
                    auditHtml += `<div class="p-2 rounded mb-2" style="background:#FFF1F2; border:1px solid #FECDD3; font-size:0.82rem;">
                        <strong style="color:#DC2626;">Soal yang belum diisi (${unanswered.length} soal) — klik nomor untuk langsung mengisi:</strong>
                        <div class="mt-2">${buildNumberChips(unanswered, '#FFFFFF', '#FCA5A5', '#B91C1C')}</div>
                    </div>`;
                }

                if (doubtful.length > 0) {
                    auditHtml += `<div class="p-2 rounded mb-2" style="background:#FFFBEB; border:1px solid #FDE68A; font-size:0.82rem;">
                        <strong style="color:#D97706;">Masih ditandai ragu-ragu:</strong>
                        <div class="mt-2">${buildNumberChips(doubtful, '#FFFFFF', '#FCD34D', '#B45309')}</div>
                    </div>`;
                }

                if (unanswered.length > 0) {
                    auditHtml += `
                        <p class="mt-2 mb-0" style="font-size:0.82rem; color:#B91C1C; font-weight:600;">
                            Jawaban belum dapat dikirim sebelum semua soal diisi.
                        </p>
                    </div>`;

                    Swal.fire({
                        title: 'Soal Belum Selesai!',
                        html: auditHtml,
                        icon: 'warning',
                        showCancelButton: false,
                        confirmButtonText: `<i class="fas fa-arrow-right mr-1"></i> Lengkapi Soal No. ${unanswered[0]}`,
                        confirmButtonColor: '#4F46E5',
                        allowOutsideClick: true,
                        width: '500px',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            goToQuestion(unanswered[0]);
                        }
                    });
                    return;
                }

                auditHtml += `
                        <p class="text-muted mt-2 mb-0" style="font-size:0.8rem;">Setelah dikumpulkan, jawaban <strong>tidak dapat diubah</strong>.</p>
                    </div>`;

                const hasDoubtful = doubtful.length > 0;

                Swal.fire({
                    title: hasDoubtful ? 'Periksa Soal Ragu-ragu' : 'Siap Dikumpulkan',
                    html: auditHtml,
                    icon: hasDoubtful ? 'warning' : 'question',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-paper-plane mr-1"></i> Ya, Kumpulkan Sekarang',
                    cancelButtonText: hasDoubtful ? '<i class="fas fa-edit mr-1"></i> Periksa Soal Ragu' : 'Batal',
                    confirmButtonColor: hasDoubtful ? '#F59E0B' : '#10B981',
                    cancelButtonColor: '#6B7280',
                    allowOutsideClick: false,
                    width: '500px',
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        await flushPendingSaves();
                        forceFinishExam();
                    } else if (hasDoubtful) {
                        goToQuestion(doubtful[0]);
                    }
                });
            };

            let isSubmitting = false;
            async function forceFinishExam() {
                if (isSubmitting) return;
                isSubmitting = true;

                const finishBtn = document.getElementById('btn-finish-exam');
                if (finishBtn) {
                    finishBtn.disabled = true;
                    finishBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengumpulkan...';
                }

                if (examTimerInterval) clearInterval(examTimerInterval);

                await flushPendingSaves();

                const form = document.getElementById('finish-form');
                form.action = '{{ request()->route("subdomain") ? route("institution.student.exam.finish", ["subdomain" => request()->route("subdomain"), "id" => $session->id]) : route("student.exam.finish", $session->id) }}';
                form.submit();
            }

            let cheatCount = 0;
            const maxCheat = 3;
            let lastCheatTime = 0;

            function reportCheat(triggerType) {
                const now = Date.now();
                if (now - lastCheatTime < 3000) return;
                lastCheatTime = now;

                const url = '{{ request()->route("subdomain") ? route("institution.student.exam.report_cheat", request()->route("subdomain")) : route("student.exam.report_cheat") }}';
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ exam_session_id: '{{ $session->id }}' })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'success') return;

                    if (data.tier === 'warning') {
                        const penalty = data.time_penalty || 120;
                        remainingSeconds = Math.max(0, remainingSeconds - penalty);

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Peringatan!',
                                html: `Kamu terdeteksi meninggalkan halaman ujian.<br><br>` +
                                    `<div style="padding:12px; background:#FFFBEB; color:#92400E; border-radius:8px; border:1px solid #FDE68A; font-size:0.9rem;">` +
                                    `Peringatan ke-<b>${data.warning_count}</b> dari 3.<br>` +
                                    `Waktu dikurangi <b>${penalty / 60} menit</b>.</div><br>` +
                                    `<span style="font-size:0.85rem; color:#64748B;">Peringatan ke-4 akan menambah catatan pelanggaran.</span>`,
                                icon: 'warning',
                                confirmButtonText: 'Lanjutkan Ujian',
                                confirmButtonColor: '#f59e0b',
                                allowOutsideClick: false,
                                backdrop: `rgba(251, 191, 36, 0.3)`
                            });
                        } else {
                            alert(`Peringatan ${data.warning_count}/3: Jangan meninggalkan halaman ujian. Waktu dikurangi 2 menit.`);
                        }

                    } else {
                        cheatCount = data.current_cheat_count;

                        if (typeof Swal === 'undefined') {
                            alert('PELANGGARAN: Jangan meninggalkan halaman ujian!');
                            if (cheatCount >= maxCheat) forceFinishExam();
                            return;
                        }

                        if (cheatCount >= maxCheat) {
                            Swal.fire({
                                title: 'DISKUALIFIKASI!',
                                text: 'Anda telah melanggar aturan ujian lebih dari ' + maxCheat + ' kali. Ujian dihentikan otomatis.',
                                icon: 'error',
                                allowOutsideClick: false,
                                confirmButtonText: 'Keluar'
                            }).then(() => forceFinishExam());
                            return;
                        }

                        Swal.fire({
                            title: 'PELANGGARAN KECURANGAN!',
                            html: `Dilarang meninggalkan halaman ujian!<br><br>` +
                                `<div style="padding:12px; background:#FEE2E2; color:#B91C1C; border-radius:8px; border:1px solid #FECACA; font-size:0.9rem;">` +
                                `Catatan Pelanggaran: <b>${cheatCount}</b> / ${maxCheat}<br>` +
                                `Status: <b>Terdeteksi Keluar Halaman</b>` +
                                `</div><br>` +
                                `<span style="font-size:0.85rem; color:#64748B;">Jika mencapai ${maxCheat} pelanggaran, ujian dihentikan otomatis.</span>`,
                            icon: 'error',
                            confirmButtonText: 'Saya Mengerti, Lanjutkan Ujian',
                            allowOutsideClick: false,
                            backdrop: `rgba(239, 68, 68, 0.4)`
                        });
                    }
                })
                .catch(err => console.error('Reporting error:', err));
            }

            document.addEventListener("visibilitychange", function () {
                if (document.hidden) reportCheat('visibility');
            });

            window.addEventListener("blur", function () {
                setTimeout(() => {
                    if (!document.hasFocus()) reportCheat('blur');
                }, 1000);
            });

            document.addEventListener("contextmenu", e => e.preventDefault());
        });
    </script>
@endpush
