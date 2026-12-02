<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use Illuminate\Http\Request;

class ExamCorrectionController extends Controller
{
    protected function getBaseRoute()
    {
        return auth()->user()->role === 'pengajar' ? 'pengajar.correction' : 'admin.correction';
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        
        $search = $request->input('search');
        $subjectId = $request->input('subject_id');
        $sort = $request->input('sort', 'az');
        $limit = $request->input('limit', 10);

        // Filter sessions by teacher subjects or admin creator
        $query = ExamSession::with(['subject'])->withCount(['attempts']);

        if ($user->role === 'pengajar') {
            $allowedSubjectIds = $user->subjects->pluck('id');
            $query->whereIn('subject_id', $allowedSubjectIds);
        } else {
            $creatorId = $user->role === 'operator' ? $user->created_by : $user->id;
            $allowedSubjectIds = \App\Models\Subject::where('created_by', $creatorId)->pluck('id');
            $query->whereIn('subject_id', $allowedSubjectIds);
        }

        if ($search) {
            $query->whereHas('subject', function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        }
        
        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }
        
        if ($sort === 'az') {
            $query->orderBy(\App\Models\Subject::select('name')->whereColumn('subjects.id', 'exam_sessions.subject_id'), 'asc');
        } elseif ($sort === 'za') {
            $query->orderBy(\App\Models\Subject::select('name')->whereColumn('subjects.id', 'exam_sessions.subject_id'), 'desc');
        } elseif ($sort === 'latest') {
            $query->latest();
        } elseif ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy(\App\Models\Subject::select('name')->whereColumn('subjects.id', 'exam_sessions.subject_id'), 'asc');
        }

        $sessions = $query->paginate($limit)->withQueryString();
        $baseRoute = $this->getBaseRoute();
        
        // Pass subjects for filter dropdown
        $subjects = \App\Models\Subject::whereIn('id', $allowedSubjectIds)->orderBy('name', 'asc')->get();

        return view('admin.correction.index', compact('sessions', 'baseRoute', 'subjects', 'search', 'subjectId', 'sort', 'limit'));
    }

    public function show(Request $request, $sessionId)
    {
        $user = auth()->user();
        $session = ExamSession::findOrFail($sessionId);

        // Security Check
        if ($user->role === 'pengajar' && !$user->subjects->contains($session->subject_id)) {
            abort(403, 'Akses Ditolak.');
        }

        $limit = $request->input('limit', 20);
        $sort = $request->input('sort', 'latest');

        $query = ExamAttempt::where('exam_session_id', $sessionId)
                            ->with('student');

        if ($sort === 'highest') {
            $query->orderBy('score', 'desc');
        } elseif ($sort === 'lowest') {
            $query->orderBy('score', 'asc');
        } else {
            $query->latest();
        }

        $attempts = $query->paginate($limit)->withQueryString();

        $baseRoute = $this->getBaseRoute();
        return view('admin.correction.show', compact('session', 'attempts', 'baseRoute', 'limit', 'sort'));
    }

    public function edit($attemptId)
    {
        $user = auth()->user();
        $attempt = ExamAttempt::withoutGlobalScope('created_by')->with([
            'student',
            'examSession.subject',
            'examSession.examPackage',
            'answers' => fn($q) => $q->withoutGlobalScope('created_by'),
            'answers.question' => fn($q) => $q->withoutGlobalScope('created_by'),
            'answers.question.options',
            'answers.option',
        ])->findOrFail($attemptId);

        $this->authorizeAttemptAccess($user, $attempt);

        $session = $attempt->examSession;
        $totalQuestions = $session->exam_package_id
            ? $session->examPackage->questions()->withoutGlobalScope('created_by')->count()
            : \App\Models\Question::withoutGlobalScope('created_by')->where('subject_id', $session->subject_id)->count();

        $essayScore = (float) $attempt->answers
            ->filter(fn($ans) => $ans->question && $ans->question->type === 'essay')
            ->sum('score');

        $objectiveScore = max(0.0, (float) ($attempt->score ?? 0) - $essayScore);

        $baseRoute = $this->getBaseRoute();
        return view('admin.correction.edit', compact('attempt', 'baseRoute', 'totalQuestions', 'objectiveScore', 'essayScore'));
    }

    public function update(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::withoutGlobalScope('created_by')
            ->with(['examSession.subject'])
            ->findOrFail($attemptId);
        $user = auth()->user();

        $this->authorizeAttemptAccess($user, $attempt);

        $request->validate([
            'scores' => 'nullable|array',
            'scores.*' => 'nullable|numeric|min:0',
        ]);

        if ($request->filled('scores')) {
            foreach ($request->scores as $answerId => $score) {
                $answer = $attempt->answers()
                    ->withoutGlobalScope('created_by')
                    ->with(['question' => fn($q) => $q->withoutGlobalScope('created_by')])
                    ->find($answerId);

                if ($answer && $answer->question && $answer->question->type === 'essay') {
                    $numericScore = (float) ($score ?? 0);
                    $answer->score = $numericScore;
                    $answer->is_correct = $numericScore > 0;
                    $answer->save();
                }
            }
        }

        // Recalculate unified score (Objective auto-grade + Essay manual scores)
        $examService = new \App\Services\ExamService();
        $totalScore = $examService->gradeAttempt($attempt);

        return redirect()->route($this->getBaseRoute() . '.show', $attempt->exam_session_id)
                         ->with('success', 'Nilai berhasil disimpan. Total Skor: ' . number_format($totalScore, 2));
    }

    private function authorizeAttemptAccess($user, ExamAttempt $attempt): void
    {
        if ($user->role === 'super_admin') {
            return;
        }

        if ($user->role === 'pengajar') {
            if (!$user->subjects->contains($attempt->examSession->subject_id)) {
                abort(403, 'Akses Ditolak.');
            }
            return;
        }

        $institutionId = $user->getInstitutionId();
        $subjectOwnerId = $attempt->examSession->subject->created_by ?? null;
        if ($subjectOwnerId && (int) $subjectOwnerId !== (int) $institutionId) {
            abort(403, 'Akses Ditolak.');
        }
    }
}
