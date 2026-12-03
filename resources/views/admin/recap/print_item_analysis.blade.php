<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analisis Butir Soal - {{ $selectedSession->title }}</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11px;
            color: #000;
            background-color: #fff;
            margin: 0;
            padding: 20px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-weight-bold { font-weight: bold; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            margin-bottom: 18px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px 4px;
            text-align: center;
        }
        .header-table th, .header-table td {
            border: none;
            padding: 2px 4px;
            text-align: left;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin: 14px 0 4px;
            text-transform: uppercase;
        }
        .page-break {
            page-break-before: always;
        }
        .check-icon { font-family: sans-serif; color: #10b981; font-weight: bold; }
        .cross-icon { font-family: sans-serif; color: #ef4444; font-weight: bold; }

        @media print {
            @page { size: landscape; margin: 1cm; }
            body { padding: 0; }
            .no-print { display: none !important; }
            th, td { border: 1px solid #000 !important; }
        }
    </style>
</head>
<body onload="window.print()">
    @php
        $summary = $analysis['summary'];
        $itemMetrics = $analysis['itemMetrics'];
        $matrixRows = $analysis['matrixRows'];
        $questions = $analysis['questions'];
    @endphp

    <div class="no-print" style="margin-bottom: 16px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #007bff; color: white; border: none; cursor: pointer; border-radius: 4px;">Cetak Laporan</button>
        <button onclick="window.close()" style="padding: 8px 16px; background: #6c757d; color: white; border: none; cursor: pointer; border-radius: 4px; margin-left: 8px;">Tutup</button>
    </div>

    <div class="text-center" style="margin-bottom: 14px; border-bottom: 3px double #000; padding-bottom: 8px;">
        <table style="width: 100%; border: none; margin: 0;">
            <tr>
                <td style="width: 15%; text-align: left; border: none;">
                    @if($institution && $institution->logo)
                        <img src="{{ asset('storage/' . $institution->logo) }}" style="width: 72px; height: auto;">
                    @endif
                </td>
                <td style="width: 70%; text-align: center; border: none;">
                    <h3 style="margin: 0; font-size: 16px;">{{ $institution->name ?? 'E-UJIAN PRO' }}</h3>
                    <p style="margin: 4px 0 0 0; font-size: 11px;">{{ $institution->address ?? '' }}</p>
                    <h2 style="margin: 10px 0 0 0; font-size: 16px; text-decoration: underline;">LAPORAN ANALISIS BUTIR SOAL</h2>
                </td>
                <td style="width: 15%; border: none;"></td>
            </tr>
        </table>
    </div>

    <table class="header-table" style="width: 100%; margin-bottom: 10px;">
        <tr>
            <td style="width: 16%;">Mata Pelajaran</td>
            <td style="width: 34%;">: <b>{{ $selectedSession->subject->name ?? '-' }}</b></td>
            <td style="width: 16%;">Nama Ujian</td>
            <td style="width: 34%;">: {{ $selectedSession->title }}</td>
        </tr>
        <tr>
            <td>Kelas / Filter</td>
            <td>: {{ $selectedGroupName ?? ($selectedSession->target_kelas ?? 'Semua Kelas') }}</td>
            <td>Tanggal Ujian</td>
            <td>: {{ \Carbon\Carbon::parse($selectedSession->start_time)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>Total Soal / Peserta</td>
            <td>: {{ $summary['total_questions'] }} Butir / {{ $summary['completed_count'] }} Peserta Selesai</td>
            <td>Nilai KKM / Ketuntasan</td>
            <td>: <b>{{ $kkm }}</b> ({{ $summary['passed_count'] }} tuntas / {{ $summary['pass_rate'] }}%)</td>
        </tr>
    </table>

    <div class="section-title">I. Analisis Kualitas Butir Soal (Teori Tes Klasik)</div>
    <table>
        <thead>
            <tr style="background-color: #f0f0f0;">
                <th style="width: 30px;">No</th>
                <th style="width: 75px;">Tipe</th>
                <th class="text-left">Cuplikan Butir Soal</th>
                <th style="width: 85px;">Capaian</th>
                <th style="width: 90px;">Kesukaran (P)</th>
                <th style="width: 95px;">Daya Pembeda (D)</th>
                <th style="width: 160px;">Distribusi Opsi / Pengecoh</th>
                <th style="width: 120px;">Rekomendasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($itemMetrics as $item)
                @php
                    $q = $item['question'];
                    $optionDist = collect($item['options_analysis'])
                        ->map(fn ($o) => $o['letter'] . ($o['is_correct'] ? '*' : '') . ':' . $o['pct'] . '%')
                        ->implode(' ');
                @endphp
                <tr>
                    <td>{{ $item['number'] }}</td>
                    <td>{{ $item['type_label'] }}</td>
                    <td class="text-left">{{ $item['preview_text'] ?: '(Media/Gambar)' }}</td>
                    <td>
                        @if($q->type === 'essay')
                            {{ $item['essay_avg_score'] ?? 0 }} / {{ $item['essay_max_score'] ?? 0 }}
                        @else
                            {{ $item['correct_count'] }}/{{ $item['total_attempts'] }} ({{ $item['difficulty_pct'] ?? 0 }}%)
                        @endif
                    </td>
                    <td>
                        {{ $item['difficulty_index'] !== null ? number_format($item['difficulty_index'], 2) : '-' }}<br>
                        <small>({{ $item['difficulty_label'] }})</small>
                    </td>
                    <td>
                        {{ $item['discrimination_index'] !== null ? number_format($item['discrimination_index'], 2) : '-' }}<br>
                        <small>({{ $item['discrimination_label'] }})</small>
                    </td>
                    <td class="text-left" style="font-size: 10px;">
                        @if($optionDist !== '')
                            {{ $optionDist }}<br>
                            <small><i>{{ $item['distractor_status'] }}</i></small>
                        @else
                            -
                        @endif
                    </td>
                    <td class="font-weight-bold">{{ $item['recommendation_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">Belum ada butir soal.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title page-break">II. Matriks Jawaban Peserta</div>
    <table>
        <thead>
            <tr style="background-color: #f0f0f0;">
                <th rowspan="2" style="width: 28px;">No</th>
                <th rowspan="2" style="width: 170px;">Nama Peserta</th>
                <th rowspan="2" style="width: 60px;">Kelas</th>
                <th colspan="{{ max(1, $questions->count()) }}">Nomor Soal</th>
                <th rowspan="2" style="width: 38px;">Benar</th>
                <th rowspan="2" style="width: 38px;">Salah</th>
                <th rowspan="2" style="width: 48px;">Skor</th>
                <th rowspan="2" style="width: 54px;">Ket.</th>
            </tr>
            <tr style="background-color: #f0f0f0;">
                @foreach($questions as $index => $question)
                    <th style="width: 20px;">{{ $index + 1 }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($matrixRows as $row)
                <tr>
                    <td>{{ $row['no'] }}</td>
                    <td class="text-left">{{ $row['student_name'] }}</td>
                    <td>{{ $row['group_name'] }}</td>
                    @foreach($questions as $question)
                        @php $cell = $row['cells'][$question->id] ?? null; @endphp
                        <td>
                            @if($question->type === 'essay')
                                {{ $cell['score'] ?? 0 }}
                            @else
                                @if($cell && $cell['is_correct'])
                                    <span class="check-icon">&#10003;</span>
                                @else
                                    <span class="cross-icon">&#10007;</span>
                                @endif
                            @endif
                        </td>
                    @endforeach
                    <td>{{ $row['correct_count'] }}</td>
                    <td>{{ $row['wrong_count'] }}</td>
                    <td class="font-weight-bold">{{ number_format($row['final_score'], 2) }}</td>
                    <td>{{ $row['passed'] ? 'Tuntas' : 'Belum' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $questions->count() + 7 }}" style="padding: 16px;">Belum ada peserta yang menyelesaikan ujian.</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($matrixRows))
            <tfoot>
                <tr style="background-color: #f0f0f0;">
                    <td colspan="3" class="text-right font-weight-bold">Tingkat Kesukaran (P):</td>
                    @foreach($itemMetrics as $item)
                        <td class="font-weight-bold" style="font-size: 9px;">
                            {{ $item['difficulty_pct'] !== null ? $item['difficulty_pct'] . '%' : '-' }}
                        </td>
                    @endforeach
                    <td colspan="4"></td>
                </tr>
                <tr style="background-color: #f0f0f0;">
                    <td colspan="3" class="text-right font-weight-bold">Daya Pembeda (D):</td>
                    @foreach($itemMetrics as $item)
                        <td class="font-weight-bold" style="font-size: 9px;">
                            {{ $item['discrimination_index'] !== null ? number_format($item['discrimination_index'], 2) : '-' }}
                        </td>
                    @endforeach
                    <td colspan="4"></td>
                </tr>
            </tfoot>
        @endif
    </table>

    <table style="width: 100%; border: none; margin-top: 28px; page-break-inside: avoid;">
        <tr>
            <td style="width: 60%; border: none;"></td>
            <td style="width: 40%; text-align: center; border: none;">
                <p>............, ........................ {{ date('Y') }}</p>
                <p>Guru Mata Pelajaran</p>
                <br><br><br>
                <p class="font-weight-bold" style="text-decoration: underline; margin-bottom: 0;">{{ $selectedSession->examPackage?->subject?->creator?->name ?? $selectedSession->subject?->creator?->name ?? '_______________________' }}</p>
                <p style="margin-top: 2px;">NIP. ....................................</p>
            </td>
        </tr>
    </table>
</body>
</html>
