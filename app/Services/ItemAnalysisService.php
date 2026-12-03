<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Question;
use Illuminate\Support\Collection;

class ItemAnalysisService
{
    public function __construct(
        protected ?ExamService $examService = null
    ) {
        $this->examService ??= new ExamService();
    }

    /**
     * Load session questions, completed/in-progress attempts, and compute
     * Classical Test Theory (CTT) metrics + student answer matrix.
     *
     * @return array{
     *   questions: Collection,
     *   availableGroups: Collection,
     *   completedCount: int,
     *   inProgressCount: int,
     *   upperLowerGroupSize: int,
     *   summary: array,
     *   itemMetrics: array<int, array>,
     *   matrixRows: array<int, array>
     * }
     */
    public function analyzeSession(ExamSession $session, float $kkm, ?int $studentGroupId = null): array
    {
        $questions = $this->loadSessionQuestions($session);

        $allAttempts = ExamAttempt::withoutGlobalScope('created_by')
            ->where('exam_session_id', $session->id)
            ->with([
                'student' => fn ($q) => $q->withoutGlobalScope('created_by')->with([
                    'group' => fn ($gq) => $gq->withoutGlobalScope('created_by'),
                ]),
                'answers' => fn ($q) => $q->withoutGlobalScope('created_by')->with('option'),
            ])
            ->orderByDesc('score')
            ->orderBy('id')
            ->get();

        $availableGroups = $allAttempts
            ->map(fn ($attempt) => $attempt->student?->group)
            ->filter()
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        if ($studentGroupId !== null) {
            $allAttempts = $allAttempts->filter(function ($attempt) use ($studentGroupId) {
                return (int) ($attempt->student?->student_group_id ?? 0) === $studentGroupId;
            })->values();
        }

        $completedAttempts = $allAttempts
            ->where('status', 'completed')
            ->sort(function ($a, $b) {
                $scoreCmp = (float) ($b->score ?? 0) <=> (float) ($a->score ?? 0);
                return $scoreCmp !== 0 ? $scoreCmp : ($a->id <=> $b->id);
            })
            ->values();

        $inProgressCount = $allAttempts->where('status', '!=', 'completed')->count();
        $completedCount = $completedAttempts->count();

        // Kelley 27% rule for N >= 8, split-half for 4 <= N <= 7, insufficient below 4.
        $groupSize = 0;
        if ($completedCount >= 8) {
            $groupSize = max(1, (int) round($completedCount * 0.27));
        } elseif ($completedCount >= 4) {
            $groupSize = (int) floor($completedCount / 2);
        }

        $upperAttempts = $groupSize > 0 ? $completedAttempts->slice(0, $groupSize)->values() : collect();
        $lowerAttempts = $groupSize > 0 ? $completedAttempts->slice($completedCount - $groupSize, $groupSize)->values() : collect();
        $upperIds = $upperAttempts->pluck('id')->flip();
        $lowerIds = $lowerAttempts->pluck('id')->flip();

        $answersByAttempt = [];
        foreach ($completedAttempts as $attempt) {
            $answersByAttempt[$attempt->id] = $attempt->answers->keyBy('question_id');
        }

        $matrixRows = $this->buildMatrixRows($completedAttempts, $questions, $answersByAttempt, $kkm);
        $itemMetrics = $this->buildItemMetrics(
            $questions,
            $completedAttempts,
            $answersByAttempt,
            $upperIds,
            $lowerIds,
            $groupSize
        );

        $summary = $this->buildSessionSummary($completedAttempts, $inProgressCount, $questions, $itemMetrics, $kkm);

        return [
            'questions' => $questions,
            'availableGroups' => $availableGroups,
            'completedCount' => $completedCount,
            'inProgressCount' => $inProgressCount,
            'upperLowerGroupSize' => $groupSize,
            'summary' => $summary,
            'itemMetrics' => $itemMetrics,
            'matrixRows' => $matrixRows,
        ];
    }

    protected function loadSessionQuestions(ExamSession $session): Collection
    {
        if ($session->exam_package_id) {
            $package = $session->examPackage()->withoutGlobalScope('created_by')->first();
            if ($package) {
                return $package->questions()
                    ->withoutGlobalScope('created_by')
                    ->with([
                        'options' => fn ($q) => $q->orderBy('id'),
                        'readingText' => fn ($q) => $q->withoutGlobalScope('created_by'),
                        'questionGroup' => fn ($q) => $q->withoutGlobalScope('created_by'),
                    ])
                    ->orderBy('questions.id')
                    ->get();
            }
        }

        return Question::withoutGlobalScope('created_by')
            ->where('subject_id', $session->subject_id)
            ->with([
                'options' => fn ($q) => $q->orderBy('id'),
                'readingText' => fn ($q) => $q->withoutGlobalScope('created_by'),
                'questionGroup' => fn ($q) => $q->withoutGlobalScope('created_by'),
            ])
            ->orderBy('id')
            ->get();
    }

    protected function buildMatrixRows(Collection $attempts, Collection $questions, array $answersByAttempt, float $kkm): array
    {
        $rows = [];

        foreach ($attempts as $index => $attempt) {
            $attemptAnswers = $answersByAttempt[$attempt->id] ?? collect();
            $cells = [];
            $correctCount = 0;
            $wrongCount = 0;

            foreach ($questions as $question) {
                $ans = $attemptAnswers->get($question->id);
                if ($question->type === 'essay') {
                    $score = $ans ? (float) ($ans->score ?? 0) : 0.0;
                    $cells[$question->id] = [
                        'type' => 'essay',
                        'is_correct' => $score > 0,
                        'score' => $score,
                        'answered' => (bool) ($ans && $ans->hasSubstantiveAnswer('essay')),
                    ];
                } else {
                    $isCorrect = $this->examService->evaluateObjectiveAnswerCorrectness($question, $ans);
                    if ($isCorrect) {
                        $correctCount++;
                    } else {
                        $wrongCount++;
                    }
                    $cells[$question->id] = [
                        'type' => $question->type,
                        'is_correct' => $isCorrect,
                        'score' => null,
                        'answered' => (bool) ($ans && $ans->hasSubstantiveAnswer($question->type)),
                    ];
                }
            }

            $finalScore = (float) ($attempt->score ?? 0);

            $rows[] = [
                'no' => $index + 1,
                'attempt' => $attempt,
                'student_name' => $attempt->student?->name ?? 'Siswa Dihapus',
                'group_name' => $attempt->student?->group?->name ?? ($attempt->student?->kelas ?? '-'),
                'cells' => $cells,
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'final_score' => $finalScore,
                'passed' => $finalScore >= $kkm,
            ];
        }

        return $rows;
    }

    protected function buildItemMetrics(
        Collection $questions,
        Collection $attempts,
        array $answersByAttempt,
        Collection $upperIds,
        Collection $lowerIds,
        int $groupSize
    ): array {
        $totalCompleted = $attempts->count();
        $totalQuestions = $questions->count();
        $defaultEssayWeight = $totalQuestions > 0 ? round(100 / $totalQuestions, 2) : 100.0;
        $metrics = [];

        foreach ($questions as $index => $question) {
            $correctCount = 0;
            $wrongCount = 0;
            $upperCorrect = 0;
            $lowerCorrect = 0;

            $essayScores = [];
            $upperEssayScores = [];
            $lowerEssayScores = [];
            $maxObservedEssayScore = 0.0;

            $optionCounts = [];
            $upperOptionCounts = [];
            $lowerOptionCounts = [];
            $blankCount = 0;

            foreach ($question->options as $opt) {
                $optionCounts[$opt->id] = 0;
                $upperOptionCounts[$opt->id] = 0;
                $lowerOptionCounts[$opt->id] = 0;
            }

            foreach ($attempts as $attempt) {
                $ans = ($answersByAttempt[$attempt->id] ?? collect())->get($question->id);
                $isUpper = $upperIds->has($attempt->id);
                $isLower = $lowerIds->has($attempt->id);

                if ($question->type === 'essay') {
                    $score = $ans ? (float) ($ans->score ?? 0) : 0.0;
                    $essayScores[] = $score;
                    if ($score > $maxObservedEssayScore) {
                        $maxObservedEssayScore = $score;
                    }
                    if ($isUpper) {
                        $upperEssayScores[] = $score;
                    }
                    if ($isLower) {
                        $lowerEssayScores[] = $score;
                    }
                    continue;
                }

                $isCorrect = $this->examService->evaluateObjectiveAnswerCorrectness($question, $ans);
                if ($isCorrect) {
                    $correctCount++;
                    if ($isUpper) {
                        $upperCorrect++;
                    }
                    if ($isLower) {
                        $lowerCorrect++;
                    }
                } else {
                    $wrongCount++;
                }

                if ($question->type === 'multiple_choice') {
                    $selectedOptId = $ans?->question_option_id;
                    if ($selectedOptId && array_key_exists($selectedOptId, $optionCounts)) {
                        $optionCounts[$selectedOptId]++;
                        if ($isUpper) {
                            $upperOptionCounts[$selectedOptId]++;
                        }
                        if ($isLower) {
                            $lowerOptionCounts[$selectedOptId]++;
                        }
                    } else {
                        $blankCount++;
                    }
                }
            }

            // Compute Difficulty Index (P) & Discrimination Index (D)
            $essayAvg = null;
            $essayMax = null;

            if ($question->type === 'essay') {
                $essayMax = max($defaultEssayWeight, $maxObservedEssayScore, 1.0);
                $essayAvg = $totalCompleted > 0 ? round(array_sum($essayScores) / $totalCompleted, 2) : 0.0;
                $difficultyIndex = $totalCompleted > 0 ? min(1.0, max(0.0, round($essayAvg / $essayMax, 2))) : null;

                if ($groupSize > 0 && $totalCompleted >= 4) {
                    $upperAvg = count($upperEssayScores) > 0 ? array_sum($upperEssayScores) / count($upperEssayScores) : 0.0;
                    $lowerAvg = count($lowerEssayScores) > 0 ? array_sum($lowerEssayScores) / count($lowerEssayScores) : 0.0;
                    $discriminationIndex = round(max(-1.0, min(1.0, ($upperAvg - $lowerAvg) / $essayMax)), 2);
                } else {
                    $discriminationIndex = null;
                }
            } else {
                $difficultyIndex = $totalCompleted > 0 ? round($correctCount / $totalCompleted, 2) : null;
                $discriminationIndex = ($groupSize > 0 && $totalCompleted >= 4)
                    ? round(($upperCorrect - $lowerCorrect) / $groupSize, 2)
                    : null;
            }

            [$difficultyLabel, $difficultyBadge] = $this->classifyDifficulty($difficultyIndex);
            [$discriminationLabel, $discriminationBadge] = $this->classifyDiscrimination($discriminationIndex);

            [$optionsAnalysis, $distractorStatus, $distractorBadge] = $this->analyzeDistractors(
                $question,
                $totalCompleted,
                $optionCounts,
                $upperOptionCounts,
                $lowerOptionCounts
            );

            [$recCode, $recLabel, $recBadge, $recNote] = $this->recommendItemQuality(
                $difficultyIndex,
                $discriminationIndex,
                $distractorStatus,
                $totalCompleted
            );

            $metrics[] = [
                'number' => $index + 1,
                'question' => $question,
                'type_label' => $this->questionTypeLabel($question->type),
                'preview_text' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $question->content)), 90),
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'total_attempts' => $totalCompleted,
                'essay_avg_score' => $essayAvg,
                'essay_max_score' => $essayMax,
                'difficulty_index' => $difficultyIndex,
                'difficulty_pct' => $difficultyIndex !== null ? round($difficultyIndex * 100, 1) : null,
                'difficulty_label' => $difficultyLabel,
                'difficulty_badge' => $difficultyBadge,
                'discrimination_index' => $discriminationIndex,
                'discrimination_label' => $discriminationLabel,
                'discrimination_badge' => $discriminationBadge,
                'options_analysis' => $optionsAnalysis,
                'blank_count' => $blankCount,
                'distractor_status' => $distractorStatus,
                'distractor_badge' => $distractorBadge,
                'recommendation_code' => $recCode,
                'recommendation_label' => $recLabel,
                'recommendation_badge' => $recBadge,
                'recommendation_note' => $recNote,
            ];
        }

        return $metrics;
    }

    protected function classifyDifficulty(?float $p): array
    {
        if ($p === null) {
            return ['Belum Ada Data', 'secondary'];
        }
        if ($p > 0.70) {
            return ['Mudah', 'info'];
        }
        if ($p >= 0.30) {
            return ['Sedang', 'success'];
        }
        return ['Sukar', 'warning'];
    }

    protected function classifyDiscrimination(?float $d): array
    {
        if ($d === null) {
            return ['Sampel < 4', 'secondary'];
        }
        if ($d >= 0.40) {
            return ['Sangat Baik', 'success'];
        }
        if ($d >= 0.30) {
            return ['Baik', 'success'];
        }
        if ($d >= 0.20) {
            return ['Cukup', 'info'];
        }
        if ($d >= 0.00) {
            return ['Jelek', 'warning'];
        }
        return ['Negatif (Terbalik)', 'danger'];
    }

    protected function analyzeDistractors(
        Question $question,
        int $totalCompleted,
        array $optionCounts,
        array $upperCounts,
        array $lowerCounts
    ): array {
        if ($question->type !== 'multiple_choice' || $question->options->isEmpty()) {
            return [[], '-', 'secondary'];
        }

        $analysis = [];
        $hasPassiveDistractor = false;
        $hasMisleadingDistractor = false;
        $letters = range('A', 'Z');

        foreach ($question->options->values() as $idx => $opt) {
            $count = $optionCounts[$opt->id] ?? 0;
            $pct = $totalCompleted > 0 ? round(($count / $totalCompleted) * 100, 1) : 0.0;
            $upper = $upperCounts[$opt->id] ?? 0;
            $lower = $lowerCounts[$opt->id] ?? 0;

            $status = 'Kunci';
            $badge = 'success';

            if (!$opt->is_correct) {
                if ($totalCompleted > 0 && ($count === 0 || ($totalCompleted >= 20 && $pct < 5.0))) {
                    $status = 'Pasif (Jarang Dipilih)';
                    $badge = 'warning';
                    $hasPassiveDistractor = true;
                } elseif ($upper > $lower && $pct >= 10.0) {
                    $status = 'Mengecoh Kelompok Atas';
                    $badge = 'danger';
                    $hasMisleadingDistractor = true;
                } else {
                    $status = 'Berfungsi';
                    $badge = 'info';
                }
            }

            $analysis[] = [
                'letter' => $letters[$idx] ?? ('O' . ($idx + 1)),
                'option_id' => $opt->id,
                'label' => trim(strip_tags((string) $opt->content)),
                'is_correct' => (bool) $opt->is_correct,
                'count' => $count,
                'pct' => $pct,
                'upper_count' => $upper,
                'lower_count' => $lower,
                'status' => $status,
                'badge' => $badge,
            ];
        }

        if ($totalCompleted === 0) {
            return [$analysis, 'Belum Ada Data', 'secondary'];
        }
        if ($hasMisleadingDistractor) {
            return [$analysis, 'Perlu Cek Kunci / Pengecoh Terbalik', 'danger'];
        }
        if ($hasPassiveDistractor) {
            return [$analysis, 'Ada Pengecoh Pasif', 'warning'];
        }
        return [$analysis, 'Semua Berfungsi', 'success'];
    }

    protected function recommendItemQuality(?float $p, ?float $d, string $distractorStatus, int $totalCompleted): array
    {
        if ($totalCompleted < 4 || $d === null || $p === null) {
            return [
                'insufficient',
                'Belum Cukup Data',
                'secondary',
                'Minimal 4 peserta selesai untuk menghitung Daya Pembeda & kelayakan.',
            ];
        }

        if ($d < 0) {
            return [
                'reject',
                'Ditolak / Cek Kunci',
                'danger',
                'Daya pembeda negatif: peserta skor rendah justru lebih sering benar.',
            ];
        }

        if ($d < 0.20) {
            $note = ($p > 0.85 || $p < 0.15)
                ? 'Soal terlalu ekstrem (' . ($p > 0.85 ? 'mudah' : 'sukar') . ') dan daya pembeda lemah.'
                : 'Daya pembeda lemah (< 0.20), perbaiki redaksi atau pengecoh.';
            return [
                $p > 0.85 || $p < 0.15 ? 'reject' : 'revise',
                $p > 0.85 || $p < 0.15 ? 'Ganti / Revisi Berat' : 'Perlu Revisi',
                $p > 0.85 || $p < 0.15 ? 'danger' : 'warning',
                $note,
            ];
        }

        if ($d < 0.30) {
            return [
                'revise',
                'Layak (Revisi Ringan)',
                'info',
                $distractorStatus === 'Ada Pengecoh Pasif'
                    ? 'Daya pembeda cukup (0.20–0.29); perbaiki pengecoh yang pasif.'
                    : 'Daya pembeda cukup (0.20–0.29); masih bisa dipertajam.',
            ];
        }

        if ($p < 0.20 || $p > 0.85) {
            return [
                'revise',
                'Layak (Catatan Kesukaran)',
                'info',
                'Daya pembeda baik, namun tingkat kesukaran ekstrem (' . ($p > 0.85 ? 'terlalu mudah' : 'terlalu sukar') . ').',
            ];
        }

        if ($distractorStatus === 'Perlu Cek Kunci / Pengecoh Terbalik') {
            return [
                'revise',
                'Layak (Cek Pengecoh)',
                'warning',
                'Ada pengecoh yang cukup sering dipilih kelompok skor atas.',
            ];
        }

        if ($distractorStatus === 'Ada Pengecoh Pasif') {
            return [
                'accepted',
                'Layak (Pengecoh Pasif)',
                'success',
                'Butir soal layak dipakai; pertimbangkan memperbaiki opsi pengecoh yang jarang dipilih.',
            ];
        }

        return [
            'accepted',
            'Layak / Diterima',
            'success',
            'Tingkat kesukaran dan daya pembeda memenuhi kriteria baik.',
        ];
    }

    protected function buildSessionSummary(
        Collection $completedAttempts,
        int $inProgressCount,
        Collection $questions,
        array $itemMetrics,
        float $kkm
    ): array {
        $completedCount = $completedAttempts->count();
        $scores = $completedAttempts->pluck('score')->map(fn ($s) => (float) ($s ?? 0));
        $passedCount = $scores->filter(fn ($s) => $s >= $kkm)->count();

        $accepted = collect($itemMetrics)->where('recommendation_code', 'accepted')->count();
        $revise = collect($itemMetrics)->where('recommendation_code', 'revise')->count();
        $rejected = collect($itemMetrics)->where('recommendation_code', 'reject')->count();

        return [
            'completed_count' => $completedCount,
            'in_progress_count' => $inProgressCount,
            'total_questions' => $questions->count(),
            'avg_score' => $completedCount > 0 ? round($scores->avg(), 2) : 0.0,
            'max_score' => $completedCount > 0 ? round($scores->max(), 2) : 0.0,
            'min_score' => $completedCount > 0 ? round($scores->min(), 2) : 0.0,
            'passed_count' => $passedCount,
            'failed_count' => $completedCount - $passedCount,
            'pass_rate' => $completedCount > 0 ? round(($passedCount / $completedCount) * 100, 1) : 0.0,
            'accepted_count' => $accepted,
            'revision_count' => $revise,
            'rejected_count' => $rejected,
            'easy_count' => collect($itemMetrics)->where('difficulty_label', 'Mudah')->count(),
            'medium_count' => collect($itemMetrics)->where('difficulty_label', 'Sedang')->count(),
            'hard_count' => collect($itemMetrics)->where('difficulty_label', 'Sukar')->count(),
        ];
    }

    protected function questionTypeLabel(string $type): string
    {
        return match ($type) {
            'multiple_choice' => 'PG',
            'multiple_choice_complex' => 'PG Kompleks',
            'boolean_grid' => 'Benar/Salah',
            'matching' => 'Menjodohkan',
            'essay' => 'Esai',
            default => strtoupper($type),
        };
    }
}
