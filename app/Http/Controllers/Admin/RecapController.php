<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ItemAnalysisExport;
use App\Http\Controllers\Controller;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\StudentGroup;
use App\Models\Subject;
use App\Services\ExamService;
use App\Services\ItemAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class RecapController extends Controller
{
    protected function getBaseRoute()
    {
        return auth()->user()->role === 'pengajar' ? 'pengajar.recap' : 'admin.recap';
    }

    protected function getAccessibleSessionsForUser($user)
    {
        if ($user->role === 'pengajar') {
            return ExamSession::whereIn('subject_id', $user->subjects->pluck('id'))
                ->with(['subject', 'examPackage'])
                ->orderByDesc('start_time')
                ->get();
        }

        if ($user->role === 'super_admin') {
            return ExamSession::with(['subject', 'examPackage'])
                ->orderByDesc('start_time')
                ->get();
        }

        $subjects = Subject::where('created_by', $user->getInstitutionId())->pluck('id');

        return ExamSession::whereIn('subject_id', $subjects)
            ->with(['subject', 'examPackage'])
            ->orderByDesc('start_time')
            ->get();
    }

    protected function authorizeSessionAccess($user, ExamSession $session): void
    {
        if ($user->role === 'super_admin') {
            return;
        }

        if ($user->role === 'pengajar') {
            if (!$user->subjects()->where('subjects.id', $session->subject_id)->exists()) {
                abort(403, 'Unauthorized access.');
            }

            return;
        }

        $institutionId = (int) $user->getInstitutionId();
        $ownerId = (int) ($session->subject?->created_by ?? $session->created_by);

        if ($ownerId !== $institutionId) {
            abort(403, 'Unauthorized access.');
        }
    }

    protected function reactivateAndExtendIfNeeded(ExamSession $session): array
    {
        $sessionUpdates = [];
        $notes = [];

        if (!$session->is_active) {
            $sessionUpdates['is_active'] = true;
            $notes[] = 'sesi diaktifkan kembali';
        }

        if ($session->end_time && $session->end_time < now()) {
            $newEnd = now()->addHours(2);
            $sessionUpdates['end_time'] = $newEnd;
            $notes[] = 'waktu diperpanjang hingga ' . $newEnd->format('H:i, d M Y');
        }

        if (!empty($sessionUpdates)) {
            $session->update($sessionUpdates);
        }

        return $notes;
    }

    public function examResult(Request $request)
    {
        $user = Auth::user();
        $examSessions = $this->getAccessibleSessionsForUser($user);

        $selectedSession = null;
        $attempts = collect([]);
        $summary = [
            'total_students' => 0,
            'avg_score' => 0,
            'max_score' => 0,
            'min_score' => 0,
            'passed' => 0,
            'failed' => 0
        ];

        if ($request->filled('exam_session_id')) {
            $sessionCheck = $examSessions->where('id', (int) $request->exam_session_id)->first();

            if ($sessionCheck) {
                $selectedSession = ExamSession::with(['subject', 'examPackage'])->find($request->exam_session_id);

                $attempts = ExamAttempt::withoutGlobalScope('created_by')
                    ->where('exam_session_id', $selectedSession->id)
                    ->with([
                        'student' => fn ($q) => $q->withoutGlobalScope('created_by')->with('group'),
                        'answers' => fn ($q) => $q->withoutGlobalScope('created_by')->with(['option', 'question.options']),
                    ])
                    ->orderByDesc('score')
                    ->get();

                if ($attempts->count() > 0) {
                    $summary['total_students'] = $attempts->count();
                    $summary['avg_score'] = $attempts->avg('score');
                    $summary['max_score'] = $attempts->max('score');
                    $summary['min_score'] = $attempts->min('score');
                    $kkm = $selectedSession->getEffectiveKkm();
                    $summary['passed'] = $attempts->where('score', '>=', $kkm)->count();
                    $summary['failed'] = $attempts->where('score', '<', $kkm)->count();
                }
            }
        }

        $baseRoute = $this->getBaseRoute();
        return view('admin.recap.exam_result', compact('examSessions', 'selectedSession', 'attempts', 'summary', 'baseRoute'));
    }

    public function printExamResult(Request $request)
    {
        $user = Auth::user();
        $selectedSession = ExamSession::with(['subject', 'examPackage.subject', 'examPackage.subject.creator'])
            ->find($request->exam_session_id);

        if (!$selectedSession) {
            abort(404);
        }

        $this->authorizeSessionAccess($user, $selectedSession);

        $attempts = ExamAttempt::withoutGlobalScope('created_by')
            ->where('exam_session_id', $selectedSession->id)
            ->with([
                'student' => fn ($q) => $q->withoutGlobalScope('created_by')->with('group'),
                'answers' => fn ($q) => $q->withoutGlobalScope('created_by'),
            ])
            ->orderByDesc('score')
            ->get();

        $subjectOwnerId = $selectedSession->subject?->created_by ?? $selectedSession->created_by;
        $institution = \App\Models\Institution::where('user_id', $subjectOwnerId)->first();

        if (!$institution) {
            $institution = \App\Models\Institution::where('user_id', $user->getInstitutionId())->first();
        }

        return view('admin.recap.print_exam_result', compact('selectedSession', 'attempts', 'institution'));
    }

    public function resetExamResult(Request $request, $exam_session_id)
    {
        $user = Auth::user();
        $session = ExamSession::with('subject')->findOrFail($exam_session_id);
        $this->authorizeSessionAccess($user, $session);

        $notes = DB::transaction(function () use ($session) {
            $attemptIds = ExamAttempt::withoutGlobalScope('created_by')
                ->where('exam_session_id', $session->id)
                ->pluck('id');

            if ($attemptIds->isNotEmpty()) {
                ExamAnswer::withoutGlobalScope('created_by')
                    ->whereIn('exam_attempt_id', $attemptIds)
                    ->delete();

                ExamAttempt::withoutGlobalScope('created_by')
                    ->whereIn('id', $attemptIds)
                    ->delete();
            }

            return $this->reactivateAndExtendIfNeeded($session);
        });

        $message = 'Semua hasil ujian pada sesi ini berhasil direset. Siswa kini dapat mengikuti ujian kembali.';
        if (!empty($notes)) {
            $message .= ' Catatan: ' . implode('; ', $notes) . '.';
        }

        return redirect()
            ->route($this->getBaseRoute() . '.exam_result', ['exam_session_id' => $exam_session_id])
            ->with('success', $message);
    }

    public function deleteExamAttempt(Request $request, $id)
    {
        $attempt = ExamAttempt::withoutGlobalScope('created_by')
            ->with('examSession.subject')
            ->findOrFail($id);

        $session = $attempt->examSession;
        if (!$session) {
            abort(404);
        }

        $this->authorizeSessionAccess(Auth::user(), $session);

        $notes = DB::transaction(function () use ($attempt, $session) {
            ExamAnswer::withoutGlobalScope('created_by')
                ->where('exam_attempt_id', $attempt->id)
                ->delete();

            $attempt->delete();

            return $this->reactivateAndExtendIfNeeded($session);
        });

        $message = 'Hasil ujian siswa berhasil dihapus. Siswa dapat mengikuti ujian kembali.';
        if (!empty($notes)) {
            $message .= ' Catatan: ' . implode(', ', $notes) . '.';
        }

        return redirect()
            ->route($this->getBaseRoute() . '.exam_result', ['exam_session_id' => $session->id])
            ->with('success', $message);
    }

    public function recalculateSessionScores(Request $request, $exam_session_id)
    {
        $user = Auth::user();
        $session = ExamSession::with('subject')->findOrFail($exam_session_id);
        $this->authorizeSessionAccess($user, $session);

        $attempts = ExamAttempt::withoutGlobalScope('created_by')
            ->where('exam_session_id', $session->id)
            ->get();

        $examService = new ExamService();
        $count = 0;

        foreach ($attempts as $attempt) {
            $examService->gradeAttempt($attempt);
            $count++;
        }

        return redirect()
            ->route($this->getBaseRoute() . '.exam_result', ['exam_session_id' => $exam_session_id])
            ->with('success', "Berhasil menghitung ulang nilai untuk $count peserta ujian. Semua nilai kompleks dan grid kini sudah terkoreksi dengan benar.");
    }

    public function itemAnalysis(Request $request, ItemAnalysisService $itemAnalysisService)
    {
        $user = Auth::user();
        $examSessions = $this->getAccessibleSessionsForUser($user);

        $selectedSession = null;
        $analysis = null;
        $kkm = $request->filled('kkm') ? (float) $request->kkm : null;
        $studentGroupId = $request->filled('student_group_id') ? (int) $request->student_group_id : null;

        if ($request->filled('exam_session_id')) {
            $sessionCheck = $examSessions->where('id', (int) $request->exam_session_id)->first();

            if ($sessionCheck) {
                $selectedSession = ExamSession::with(['subject', 'examPackage'])->find($sessionCheck->id);
                $kkm ??= $selectedSession->getEffectiveKkm();
                $analysis = $itemAnalysisService->analyzeSession($selectedSession, $kkm, $studentGroupId);
            }
        }

        $kkm ??= 75.0;
        $baseRoute = $this->getBaseRoute();

        return view('admin.recap.item_analysis', compact(
            'examSessions',
            'selectedSession',
            'analysis',
            'kkm',
            'studentGroupId',
            'baseRoute'
        ));
    }

    public function printItemAnalysis(Request $request, ItemAnalysisService $itemAnalysisService)
    {
        $user = Auth::user();
        $selectedSession = ExamSession::with(['subject', 'examPackage.subject.creator'])->find($request->exam_session_id);

        if (!$selectedSession) {
            abort(404);
        }

        $this->authorizeSessionAccess($user, $selectedSession);

        $kkm = $request->filled('kkm') ? (float) $request->kkm : $selectedSession->getEffectiveKkm();
        $studentGroupId = $request->filled('student_group_id') ? (int) $request->student_group_id : null;
        $selectedGroupName = $studentGroupId
            ? StudentGroup::withoutGlobalScope('created_by')->where('id', $studentGroupId)->value('name')
            : null;

        $analysis = $itemAnalysisService->analyzeSession($selectedSession, $kkm, $studentGroupId);

        $subjectOwnerId = $selectedSession->subject?->created_by ?? $selectedSession->created_by;
        $institution = \App\Models\Institution::where('user_id', $subjectOwnerId)->first()
            ?? \App\Models\Institution::where('user_id', $user->getInstitutionId())->first();

        return view('admin.recap.print_item_analysis', compact(
            'selectedSession',
            'analysis',
            'kkm',
            'studentGroupId',
            'selectedGroupName',
            'institution'
        ));
    }

    public function exportItemAnalysis(Request $request, ItemAnalysisService $itemAnalysisService)
    {
        $user = Auth::user();
        $selectedSession = ExamSession::with(['subject', 'examPackage'])->find($request->exam_session_id);

        if (!$selectedSession) {
            abort(404);
        }

        $this->authorizeSessionAccess($user, $selectedSession);

        $kkm = $request->filled('kkm') ? (float) $request->kkm : $selectedSession->getEffectiveKkm();
        $studentGroupId = $request->filled('student_group_id') ? (int) $request->student_group_id : null;

        $analysis = $itemAnalysisService->analyzeSession($selectedSession, $kkm, $studentGroupId);
        $filename = 'analisis-butir-soal-' . Str::slug($selectedSession->title ?: 'ujian') . '.xlsx';

        return Excel::download(new ItemAnalysisExport($selectedSession, $analysis, $kkm), $filename);
    }

    public function showAttempt(Request $request, $p1, $p2 = null)
    {
        // Handle optional subdomain parameter
        $id = $p2 ?? $p1;
        $user = Auth::user();
        
        // 1. Get fundamental attempt data
        $attempt = \App\Models\ExamAttempt::with(['examSession.subject', 'examSession.examPackage', 'student'])
                    ->where('id', $id)
                    ->firstOrFail();

        // Optional: access control to ensure user can view this session
        $selectedSession = $attempt->examSession;
        $hasAccess = false;
        if ($user->role === 'pengajar') {
             $allowedSubjectIds = $user->subjects->pluck('id')->toArray();
             if (in_array($selectedSession->subject_id, $allowedSubjectIds)) {
                 $hasAccess = true;
             }
        } else {
             $creatorId = in_array($user->role, ['operator', 'pengajar']) ? $user->created_by : $user->id;
             if ($selectedSession->subject->created_by == $creatorId) {
                 $hasAccess = true;
             }
        }

        if (!$hasAccess && $user->role !== 'super_admin') {
            abort(403, 'Unauthorized access.');
        }

        // 2. Fetch all answers for statistics (before pagination)
        $allAnswers = $attempt->answers()->with(['question', 'option'])->get();
        
        $stats = [
            'total' => $allAnswers->count(),
            'correct' => 0,
            'wrong' => 0,
            'empty' => 0,
            'essay' => 0,
        ];

        foreach ($allAnswers as $ans) {
            $questionType = $ans->question->type ?? 'multiple_choice';

            if ($questionType === 'essay') {
                if ($ans->answer_text) {
                    $stats['essay']++;
                } else {
                    $stats['empty']++;
                }
            } else {
                // Objective types (PG Tunggal, PG Kompleks, Benar/Salah)
                if ($ans->question_option_id || $ans->answer_text) {
                    if ($ans->is_correct) {
                        $stats['correct']++;
                    } else {
                        $stats['wrong']++;
                    }
                } else {
                    $stats['empty']++;
                }
            }
        }

        // 3. Paginate answers for display
        $perPage = request()->get('per_page', 10);
        $answers = $attempt->answers()
                    ->with(['question.options', 'option'])
                    ->paginate($perPage)
                    ->appends(['per_page' => $perPage]); // Keep parameter in pagination links
                    
        $baseRoute = $this->getBaseRoute();

        return view('admin.recap.show_attempt', compact('attempt', 'answers', 'stats', 'perPage', 'baseRoute'));
    }
}
