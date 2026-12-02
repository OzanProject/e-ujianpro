<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ExamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamCorrectionController extends Controller
{
    protected function getBaseRoute(): string
    {
        return auth()->user()->role === 'pengajar' ? 'pengajar.correction' : 'admin.correction';
    }

    protected function getAccessibleSubjects()
    {
        $user = auth()->user();

        if ($user->role === 'pengajar') {
            return $user->subjects()->orderBy('name', 'asc')->get();
        }

        if ($user->role === 'super_admin') {
            return Subject::orderBy('name', 'asc')->get();
        }

        return Subject::where('created_by', $user->getInstitutionId())
            ->orderBy('name', 'asc')
            ->get();
    }

    protected function authorizeSessionAccess(ExamSession $session): void
    {
        $user = auth()->user();

        if ($user->role === 'super_admin') {
            return;
        }

        if ($user->role === 'pengajar') {
            if (!$user->subjects()->where('subjects.id', $session->subject_id)->exists()) {
                abort(403, 'Akses Ditolak.');
            }

            return;
        }

        $institutionId = (int) $user->getInstitutionId();
        $subjectOwnerId = (int) ($session->subject?->created_by ?? $session->created_by);

        if ($subjectOwnerId !== $institutionId) {
            abort(403, 'Akses Ditolak.');
        }
    }

    protected function getSessionQuestionsOrdered(ExamSession $session)
    {
        if ($session->exam_package_id && $session->examPackage) {
            return $session->examPackage->questions()
                ->withoutGlobalScope('created_by')
                ->with(['options', 'readingText'])
                ->orderBy('questions.id', 'asc')
                ->get();
        }

        return Question::withoutGlobalScope('created_by')
            ->where('subject_id', $session->subject_id)
            ->with(['options', 'readingText'])
            ->orderBy('id', 'asc')
            ->get();
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $subjectId = $request->input('subject_id');
        $sort = $request->input('sort', 'az');
        $limit = in_array((int) $request->input('limit', 10), [10, 20, 50, 100], true)
            ? (int) $request->input('limit', 10)
            : 10;

        $subjects = $this->getAccessibleSubjects();
        $allowedSubjectIds = $subjects->pluck('id');

        $query = ExamSession::query()
            ->whereIn('subject_id', $allowedSubjectIds)
            ->with(['subject', 'examPackage'])
            ->withCount([
                'attempts' => fn ($q) => $q->withoutGlobalScope('created_by'),
                'attempts as completed_attempts_count' => fn ($q) => $q
                    ->withoutGlobalScope('created_by')
                    ->where('status', 'completed'),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('target_kelas', 'like', "%{$search}%")
                    ->orWhereHas('subject', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        $subjectNameSubquery = Subject::withoutGlobalScopes()
            ->select('name')
            ->whereColumn('subjects.id', 'exam_sessions.subject_id')
            ->limit(1);

        switch ($sort) {
            case 'za':
                $query->orderBy($subjectNameSubquery, 'desc')->orderBy('end_time', 'desc');
                break;
            case 'latest':
                $query->latest();
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
                break;
            case 'end_desc':
                $query->orderBy('end_time', 'desc');
                break;
            case 'az':
            default:
                $sort = 'az';
                $query->orderBy($subjectNameSubquery, 'asc')->orderBy('end_time', 'desc');
                break;
        }

        $sessions = $query->paginate($limit)->withQueryString();
        $baseRoute = $this->getBaseRoute();

        return view('admin.correction.index', compact(
            'sessions',
            'baseRoute',
            'subjects',
            'search',
            'subjectId',
            'sort',
            'limit'
        ));
    }

    public function show(Request $request, $sessionId)
    {
        $session = ExamSession::with(['subject', 'examPackage'])->findOrFail($sessionId);
        $this->authorizeSessionAccess($session);

        $limit = in_array((int) $request->input('limit', 20), [10, 20, 50, 100], true)
            ? (int) $request->input('limit', 20)
            : 20;
        $sort = $request->input('sort', 'latest');
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');
        $essayFilter = $request->input('essay_filter');

        $hasEssayInSession = $session->exam_package_id && $session->examPackage
            ? $session->examPackage->questions()->withoutGlobalScope('created_by')->where('type', 'essay')->exists()
            : Question::withoutGlobalScope('created_by')->where('subject_id', $session->subject_id)->where('type', 'essay')->exists();

        $query = ExamAttempt::withoutGlobalScope('created_by')
            ->where('exam_session_id', $sessionId)
            ->with(['student' => fn ($q) => $q->withoutGlobalScope('created_by')])
            ->withSum([
                'answers as essay_score' => fn ($q) => $q
                    ->withoutGlobalScope('created_by')
                    ->whereHas('question', fn ($qq) => $qq->withoutGlobalScope('created_by')->where('type', 'essay')),
            ], 'score')
            ->withCount([
                'answers as essay_answers_count' => fn ($q) => $q
                    ->withoutGlobalScope('created_by')
                    ->whereHas('question', fn ($qq) => $qq->withoutGlobalScope('created_by')->where('type', 'essay')),
            ]);

        if ($search !== '') {
            $query->whereHas('student', function ($sq) use ($search) {
                $sq->withoutGlobalScope('created_by')
                    ->where(function ($inner) use ($search) {
                        $inner->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%")
                            ->orWhere('kelas', 'like', "%{$search}%");
                    });
            });
        }

        if ($status && in_array($status, ['completed', 'in_progress'], true)) {
            $query->where('status', $status);
        }

        if ($essayFilter === 'needs_grading') {
            $query->whereHas('answers', function ($aq) {
                $aq->withoutGlobalScope('created_by')
                    ->where(function ($scoreQ) {
                        $scoreQ->whereNull('score')->orWhere('score', '<=', 0);
                    })
                    ->whereHas('question', fn ($qq) => $qq->withoutGlobalScope('created_by')->where('type', 'essay'));
            });
        } elseif ($essayFilter === 'graded') {
            $query->whereHas('answers', function ($aq) {
                $aq->withoutGlobalScope('created_by')
                    ->where('score', '>', 0)
                    ->whereHas('question', fn ($qq) => $qq->withoutGlobalScope('created_by')->where('type', 'essay'));
            });
        }

        $studentNameSubquery = Student::withoutGlobalScopes()
            ->select('name')
            ->whereColumn('students.id', 'exam_attempts.student_id')
            ->limit(1);

        switch ($sort) {
            case 'highest':
                $query->orderBy('score', 'desc');
                break;
            case 'lowest':
                $query->orderBy('score', 'asc');
                break;
            case 'name_asc':
                $query->orderBy($studentNameSubquery, 'asc');
                break;
            case 'latest':
            default:
                $sort = 'latest';
                $query->latest();
                break;
        }

        $attempts = $query->paginate($limit)->withQueryString();
        $baseRoute = $this->getBaseRoute();

        return view('admin.correction.show', compact(
            'session',
            'attempts',
            'baseRoute',
            'limit',
            'sort',
            'search',
            'status',
            'essayFilter',
            'hasEssayInSession'
        ));
    }

    public function edit($attemptId)
    {
        $attempt = ExamAttempt::withoutGlobalScope('created_by')->with([
            'student' => fn ($q) => $q->withoutGlobalScope('created_by'),
            'examSession.subject',
            'examSession.examPackage',
            'answers' => fn ($q) => $q->withoutGlobalScope('created_by'),
            'answers.question' => fn ($q) => $q->withoutGlobalScope('created_by'),
            'answers.question.options',
            'answers.question.readingText',
            'answers.option',
        ])->findOrFail($attemptId);

        if ($attempt->examSession) {
            $this->authorizeSessionAccess($attempt->examSession);
        } else {
            $this->authorizeAttemptFallback(auth()->user(), $attempt);
        }

        $session = $attempt->examSession;
        $sessionQuestions = $session ? $this->getSessionQuestionsOrdered($session) : collect();
        $answersByQuestionId = $attempt->answers->keyBy('question_id');

        $orderedItems = collect();
        $seenQuestionIds = [];
        $questionNumber = 1;

        foreach ($sessionQuestions as $question) {
            $seenQuestionIds[$question->id] = true;
            $orderedItems->push([
                'number' => $questionNumber++,
                'question' => $question,
                'answer' => $answersByQuestionId->get($question->id),
            ]);
        }

        // Preserve any answered questions that are no longer attached to the package.
        foreach ($attempt->answers as $answer) {
            if ($answer->question && !isset($seenQuestionIds[$answer->question_id])) {
                $orderedItems->push([
                    'number' => $questionNumber++,
                    'question' => $answer->question,
                    'answer' => $answer,
                ]);
            }
        }

        $totalQuestions = $sessionQuestions->count() > 0 ? $sessionQuestions->count() : $orderedItems->count();
        $essayCount = $orderedItems->filter(fn ($item) => ($item['question']->type ?? '') === 'essay')->count();
        $objectiveCount = $orderedItems->count() - $essayCount;

        $essayScore = (float) $attempt->answers
            ->filter(fn ($ans) => $ans->question && $ans->question->type === 'essay')
            ->sum('score');

        $objectiveScore = max(0.0, (float) ($attempt->score ?? 0) - $essayScore);

        $sessionAttemptIds = ExamAttempt::withoutGlobalScope('created_by')
            ->where('exam_session_id', $attempt->exam_session_id)
            ->orderBy('id', 'asc')
            ->pluck('id');

        $currentIndex = $sessionAttemptIds->search($attempt->id);
        $prevAttemptId = ($currentIndex !== false && $currentIndex > 0) ? $sessionAttemptIds[$currentIndex - 1] : null;
        $nextAttemptId = ($currentIndex !== false && $currentIndex < $sessionAttemptIds->count() - 1) ? $sessionAttemptIds[$currentIndex + 1] : null;
        $currentPosition = $currentIndex !== false ? $currentIndex + 1 : 1;
        $totalAttempts = $sessionAttemptIds->count();

        $baseRoute = $this->getBaseRoute();

        return view('admin.correction.edit', compact(
            'attempt',
            'baseRoute',
            'orderedItems',
            'totalQuestions',
            'essayCount',
            'objectiveCount',
            'objectiveScore',
            'essayScore',
            'prevAttemptId',
            'nextAttemptId',
            'currentPosition',
            'totalAttempts'
        ));
    }

    public function update(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::withoutGlobalScope('created_by')
            ->with(['examSession.subject'])
            ->findOrFail($attemptId);

        if ($attempt->examSession) {
            $this->authorizeSessionAccess($attempt->examSession);
        } else {
            $this->authorizeAttemptFallback(auth()->user(), $attempt);
        }

        $request->validate([
            'scores' => 'nullable|array',
            'scores.*' => 'nullable|numeric|min:0|max:100',
            'next_action' => 'nullable|in:list,next',
            'next_attempt_id' => 'nullable|integer',
        ]);

        $totalScore = DB::transaction(function () use ($request, $attempt) {
            if ($request->filled('scores')) {
                foreach ($request->scores as $answerId => $score) {
                    $answer = $attempt->answers()
                        ->withoutGlobalScope('created_by')
                        ->with(['question' => fn ($q) => $q->withoutGlobalScope('created_by')])
                        ->find($answerId);

                    if ($answer && $answer->question && $answer->question->type === 'essay') {
                        $numericScore = (float) ($score ?? 0);
                        $answer->score = $numericScore;
                        $answer->is_correct = $numericScore > 0;
                        $answer->save();
                    }
                }
            }

            // Recalculate unified score (Objective auto-grade + Essay manual scores).
            $examService = new ExamService();

            return $examService->gradeAttempt($attempt);
        });

        $successMessage = 'Nilai berhasil disimpan (' . ($attempt->student?->name ?? 'Peserta') . ' - Total Skor: ' . number_format($totalScore, 2) . ').';

        if ($request->input('next_action') === 'next') {
            $nextId = null;

            if ($request->filled('next_attempt_id')) {
                $nextId = ExamAttempt::withoutGlobalScope('created_by')
                    ->where('exam_session_id', $attempt->exam_session_id)
                    ->where('id', (int) $request->input('next_attempt_id'))
                    ->value('id');
            }

            if (!$nextId) {
                $nextId = ExamAttempt::withoutGlobalScope('created_by')
                    ->where('exam_session_id', $attempt->exam_session_id)
                    ->where('id', '>', $attempt->id)
                    ->orderBy('id', 'asc')
                    ->value('id');
            }

            if ($nextId) {
                return redirect()->route($this->getBaseRoute() . '.edit', $nextId)
                    ->with('success', $successMessage);
            }
        }

        return redirect()->route($this->getBaseRoute() . '.show', $attempt->exam_session_id)
            ->with('success', $successMessage);
    }

    private function authorizeAttemptFallback($user, ExamAttempt $attempt): void
    {
        if ($user->role === 'super_admin') {
            return;
        }

        if ((int) $attempt->created_by !== (int) $user->getInstitutionId()) {
            abort(403, 'Akses Ditolak.');
        }
    }
}
