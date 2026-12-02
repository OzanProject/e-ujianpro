<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamAnswer;
use App\Models\Question;
use App\Models\ScoreScale;
use App\Models\Institution;

class ExamService
{
  /**
   * Grade an exam attempt by evaluating objective questions (auto-graded / scaled)
   * and summing manually graded essay scores without overwriting each other.
   */
  public function gradeAttempt(ExamAttempt $attempt)
  {
    $attempt->loadMissing([
      'examSession.subject' => fn ($q) => $q->withoutGlobalScope('created_by'),
    ]);
    $session = $attempt->examSession;

    // 1. Fetch Questions & Answers
    $questions = $this->getQuestionsForSession($session);
    $answers = ExamAnswer::withoutGlobalScope('created_by')
      ->where('exam_attempt_id', $attempt->id)
      ->get();

    // 2. Evaluate Objective Answers & Calculate Stats per Group
    $groups = $this->calculateGroupStats($questions, $answers);

    // 3. Calculate Objective Score (Linear or Scaled)
    [$objectiveScore, $usesScale] = $this->calculateObjectiveScore($groups, $questions->count(), $session);

    // 4. Sync per-question score on objective answers & sum Essay scores
    $essayScore = $this->syncAnswerScoresAndSumEssays($questions, $answers, $usesScale);

    $finalScore = $objectiveScore + $essayScore;

    $attempt->score = $finalScore;
    $attempt->save();

    return $finalScore;
  }

  /**
   * Compute objective, essay, and total score breakdown without mutating DB rows.
   *
   * @return array{
   *   objective_score: float,
   *   essay_score: float,
   *   total_score: float,
   *   total_questions: int,
   *   objective_questions_count: int,
   *   objective_correct_count: int,
   *   essay_questions_count: int,
   *   uses_scale: bool,
   *   per_question_weight: float,
   *   essay_max_total: float,
   *   essay_max_per_question: float
   * }
   */
  public function previewAttemptBreakdown(ExamAttempt $attempt): array
  {
    $attempt->loadMissing([
      'examSession.subject' => fn ($q) => $q->withoutGlobalScope('created_by'),
    ]);
    $session = $attempt->examSession;
    if (!$session) {
      return [
        'objective_score' => 0.0,
        'essay_score' => 0.0,
        'total_score' => (float) ($attempt->score ?? 0),
        'total_questions' => 0,
        'objective_questions_count' => 0,
        'objective_correct_count' => 0,
        'essay_questions_count' => 0,
        'uses_scale' => false,
        'per_question_weight' => 0.0,
        'essay_max_total' => 0.0,
        'essay_max_per_question' => 0.0,
      ];
    }

    $questions = $this->getQuestionsForSession($session);
    $answers = ExamAnswer::withoutGlobalScope('created_by')
      ->where('exam_attempt_id', $attempt->id)
      ->with(['question' => fn ($q) => $q->withoutGlobalScope('created_by')])
      ->get();

    $groups = $this->calculateGroupStats($questions, $answers, false);
    [$objectiveScore, $usesScale] = $this->calculateObjectiveScore($groups, $questions->count(), $session);

    $objectiveQuestionsCount = collect($groups)->sum('total');
    $objectiveCorrectCount = collect($groups)->sum('correct');
    $essayQuestionsCount = $questions->where('type', 'essay')->count();
    $totalQuestions = $questions->count();

    $essayScore = 0.0;
    foreach ($answers as $ans) {
      $q = $questions[$ans->question_id] ?? $ans->question;
      if ($q && $q->type === 'essay') {
        $essayScore += (float) ($ans->score ?? 0);
      }
    }

    $perQuestionWeight = (!$usesScale && $totalQuestions > 0) ? round(100 / $totalQuestions, 2) : 0.0;
    $essayMaxTotal = (!$usesScale && $totalQuestions > 0)
      ? round(($essayQuestionsCount / $totalQuestions) * 100, 2)
      : max(0.0, round(100 - (float) $objectiveScore, 2));
    $essayMaxPerQuestion = (!$usesScale && $totalQuestions > 0)
      ? round(100 / $totalQuestions, 2)
      : ($essayQuestionsCount > 0 ? round($essayMaxTotal / $essayQuestionsCount, 2) : 0.0);

    return [
      'objective_score' => round((float) $objectiveScore, 2),
      'essay_score' => round((float) $essayScore, 2),
      'total_score' => round((float) $objectiveScore + $essayScore, 2),
      'total_questions' => $totalQuestions,
      'objective_questions_count' => $objectiveQuestionsCount,
      'objective_correct_count' => $objectiveCorrectCount,
      'essay_questions_count' => $essayQuestionsCount,
      'uses_scale' => $usesScale,
      'per_question_weight' => $perQuestionWeight,
      'essay_max_total' => $essayMaxTotal,
      'essay_max_per_question' => $essayMaxPerQuestion,
    ];
  }

  private function getQuestionsForSession($session)
  {
    if ($session->exam_package_id) {
      $package = $session->examPackage()->withoutGlobalScope('created_by')->first();
      if ($package) {
        return $package->questions()
          ->withoutGlobalScope('created_by')
          ->with(['questionGroup', 'options'])
          ->get()
          ->keyBy('id');
      }
    }

    return Question::withoutGlobalScope('created_by')
      ->where('subject_id', $session->subject_id)
      ->with(['questionGroup', 'options'])
      ->get()
      ->keyBy('id');
  }

  private function calculateGroupStats($questions, $answers, bool $persistChanges = true)
  {
    $groups = [];

    // Initialize groups for objective questions
    foreach ($questions as $q) {
      if ($q->type === 'essay') {
        continue;
      }

      $groupId = $q->question_group_id ?? 'default';
      if (!isset($groups[$groupId])) {
        $groups[$groupId] = ['total' => 0, 'correct' => 0];
      }
      $groups[$groupId]['total']++;
    }

    // Process Objective Answers
    foreach ($answers as $ans) {
      $q = $questions[$ans->question_id] ?? null;
      if (!$q || $q->type === 'essay') {
        continue;
      }

      $groupId = $q->question_group_id ?? 'default';
      $isCorrect = false;

      if ($q->type === 'multiple_choice') {
        $opt = $q->options->where('id', $ans->question_option_id)->first();
        $isCorrect = $opt && $opt->is_correct;
      } elseif ($q->type === 'multiple_choice_complex') {
        $correctOptionIds = $q->options->where('is_correct', true)->pluck('id')->toArray();
        $selectedOptionIds = [];
        if ($ans->answer_text) {
          $decoded = json_decode($ans->answer_text, true);
          if (is_array($decoded)) {
            $selectedOptionIds = array_map('intval', $decoded);
          }
        }
        $correctOptionIds = array_map('intval', $correctOptionIds);
        sort($correctOptionIds);
        sort($selectedOptionIds);
        $isCorrect = (!empty($correctOptionIds) && $correctOptionIds === $selectedOptionIds);
      } elseif ($q->type === 'boolean_grid') {
        $studentAnswers = [];
        if ($ans->answer_text) {
          $decoded = json_decode($ans->answer_text, true);
          if (is_array($decoded)) {
            $studentAnswers = $decoded;
          }
        }
        if ($q->options->isEmpty()) {
          $isCorrect = false;
        } else {
          $isCorrect = true;
          foreach ($q->options as $opt) {
            $expectedVal = $opt->is_correct ? "1" : "0";
            $studentVal = isset($studentAnswers[$opt->id]) ? (string) $studentAnswers[$opt->id] : null;
            if ($studentVal !== $expectedVal) {
              $isCorrect = false;
              break;
            }
          }
        }
      } elseif ($q->type === 'matching') {
        $studentAnswers = [];
        if ($ans->answer_text) {
          $decoded = json_decode($ans->answer_text, true);
          if (is_array($decoded)) {
            $studentAnswers = $decoded;
          }
        }
        $pairOptions = $q->options->filter(function ($opt) {
          return $opt->is_correct
            && trim(strip_tags((string) $opt->content)) !== ''
            && trim(strip_tags((string) $opt->match_content)) !== '';
        });

        if ($pairOptions->isEmpty()) {
          $isCorrect = false;
        } else {
          $isCorrect = true;
          foreach ($pairOptions as $opt) {
            $chosenOptionId = $studentAnswers[$opt->id] ?? null;
            $chosenOption = $chosenOptionId ? $q->options->where('id', (int) $chosenOptionId)->first() : null;
            if (!$chosenOption || trim((string) $chosenOption->match_content) !== trim((string) $opt->match_content)) {
              $isCorrect = false;
              break;
            }
          }
        }
      }

      // Sync correctness if changed (e.g. answer key changed)
      if ($persistChanges && $ans->is_correct != $isCorrect) {
        $ans->is_correct = $isCorrect;
        $ans->save();
      }

      if ($isCorrect) {
        $groups[$groupId]['correct']++;
      }
    }

    return $groups;
  }

  /**
   * Calculate total objective score and report whether ScoreScale was used.
   *
   * @return array{0: float, 1: bool}
   */
  private function calculateObjectiveScore($groups, $totalQuestions, $session): array
  {
    $scaledTotal = 0;
    $activeScalesCount = 0;
    $totalCorrectObjective = 0;

    $institutionId = null;
    if ($session->subject && $session->subject->created_by) {
      $institutionId = Institution::where('user_id', $session->subject->created_by)->value('id');
    }

    foreach ($groups as $groupId => $stats) {
      $totalCorrectObjective += $stats['correct'];

      if ($groupId === 'default') {
        continue;
      }

      $scale = null;
      if ($institutionId) {
        $scale = ScoreScale::where('institution_id', $institutionId)
          ->where('question_group_id', $groupId)
          ->where('correct_count', $stats['correct'])
          ->first();
      }

      if ($scale) {
        $scaledTotal += $scale->scaled_score;
        $activeScalesCount++;
      }
    }

    if ($activeScalesCount > 0) {
      return [(float) $scaledTotal, true];
    }

    $linearScore = $totalQuestions > 0 ? ($totalCorrectObjective / $totalQuestions) * 100 : 0;

    return [(float) $linearScore, false];
  }

  /**
   * Keep objective per-answer score synced in linear mode and sum manual essay scores.
   */
  private function syncAnswerScoresAndSumEssays($questions, $answers, bool $usesScale): float
  {
    $totalQuestions = $questions->count();
    $essayScoreSum = 0.0;

    foreach ($answers as $ans) {
      $q = $questions[$ans->question_id] ?? $ans->question()->withoutGlobalScope('created_by')->first();
      if (!$q) {
        continue;
      }

      if ($q->type === 'essay') {
        $score = (float) ($ans->score ?? 0);
        $essayScoreSum += $score;

        $expectedCorrect = $score > 0;
        if ((bool) $ans->is_correct !== $expectedCorrect) {
          $ans->is_correct = $expectedCorrect;
          $ans->save();
        }
      } elseif (!$usesScale && $totalQuestions > 0) {
        $expectedScore = $ans->is_correct ? round(100 / $totalQuestions, 2) : 0.0;
        if ((float) $ans->score !== (float) $expectedScore) {
          $ans->score = $expectedScore;
          $ans->save();
        }
      }
    }

    return $essayScoreSum;
  }
}
