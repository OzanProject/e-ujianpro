<?php

namespace App\Exports;

use App\Models\ExamSession;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class ItemAnalysisExport implements WithMultipleSheets
{
    public function __construct(
        protected ExamSession $session,
        protected array $analysis,
        protected float $kkm
    ) {
    }

    public function sheets(): array
    {
        return [
            new ItemQualitySheet($this->analysis['itemMetrics']),
            new StudentAnswerMatrixSheet($this->analysis['questions'], $this->analysis['matrixRows']),
        ];
    }
}

class ItemQualitySheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function __construct(protected array $itemMetrics)
    {
    }

    public function title(): string
    {
        return 'Kualitas Butir Soal';
    }

    public function headings(): array
    {
        return [
            'No Soal',
            'Tipe',
            'Cuplikan Soal',
            'Peserta Selesai',
            'Jawab Benar / Rata-rata Esai',
            'Tingkat Kesukaran (P)',
            'Kategori Kesukaran',
            'Daya Pembeda (D)',
            'Kategori Daya Pembeda',
            'Status Pengecoh',
            'Distribusi Opsi',
            'Rekomendasi',
            'Catatan',
        ];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->itemMetrics as $item) {
            $q = $item['question'];
            $correctOrAvg = $q->type === 'essay'
                ? ($item['essay_avg_score'] . ' / ' . $item['essay_max_score'])
                : ($item['correct_count'] . ' (' . ($item['difficulty_pct'] ?? 0) . '%)');

            $optionDist = collect($item['options_analysis'])
                ->map(fn ($o) => $o['letter'] . ($o['is_correct'] ? '*' : '') . ': ' . $o['count'] . ' (' . $o['pct'] . '%)')
                ->implode(' | ');

            $rows[] = [
                $item['number'],
                $item['type_label'],
                $item['preview_text'],
                $item['total_attempts'],
                $correctOrAvg,
                $item['difficulty_index'] !== null ? number_format($item['difficulty_index'], 2) : '-',
                $item['difficulty_label'],
                $item['discrimination_index'] !== null ? number_format($item['discrimination_index'], 2) : '-',
                $item['discrimination_label'],
                $item['distractor_status'],
                $optionDist !== '' ? $optionDist : '-',
                $item['recommendation_label'],
                $item['recommendation_note'],
            ];
        }

        return $rows;
    }
}

class StudentAnswerMatrixSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function __construct(
        protected $questions,
        protected array $matrixRows
    ) {
    }

    public function title(): string
    {
        return 'Matriks Jawaban Siswa';
    }

    public function headings(): array
    {
        $headers = ['No', 'Nama Peserta', 'Kelas'];
        foreach ($this->questions as $idx => $q) {
            $headers[] = 'S' . ($idx + 1);
        }
        $headers[] = 'Benar (Objektif)';
        $headers[] = 'Salah (Objektif)';
        $headers[] = 'Nilai Akhir';
        $headers[] = 'Ketuntasan';

        return $headers;
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->matrixRows as $row) {
            $line = [
                $row['no'],
                $row['student_name'],
                $row['group_name'],
            ];

            foreach ($this->questions as $q) {
                $cell = $row['cells'][$q->id] ?? null;
                if ($q->type === 'essay') {
                    $line[] = $cell ? $cell['score'] : 0;
                } else {
                    $line[] = ($cell && $cell['is_correct']) ? 1 : 0;
                }
            }

            $line[] = $row['correct_count'];
            $line[] = $row['wrong_count'];
            $line[] = number_format($row['final_score'], 2);
            $line[] = $row['passed'] ? 'Tuntas' : 'Belum';

            $rows[] = $line;
        }

        return $rows;
    }
}
