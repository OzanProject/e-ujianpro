<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamSessionRequest;
use App\Http\Requests\UpdateExamSessionRequest;
use App\Models\ExamPackage;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExamSessionController extends Controller
{
    protected function getBaseRoute(): string
    {
        return auth()->user()->role === 'pengajar' ? 'pengajar.exam_session' : 'admin.exam_session';
    }

    protected function getAccessibleSubjects()
    {
        $user = auth()->user();

        if ($user->role === 'pengajar') {
            return $user->subjects()->orderBy('name')->get();
        }

        return Subject::where('created_by', $user->getInstitutionId())
            ->orderBy('name')
            ->get();
    }

    protected function getActiveExamTypes()
    {
        return ExamType::where('created_by', auth()->user()->getInstitutionId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    protected function canAccessSession(ExamSession $examSession): bool
    {
        $user = auth()->user();

        if ($user->role === 'pengajar') {
            return $user->subjects()->where('subjects.id', $examSession->subject_id)->exists();
        }

        if ($user->role === 'super_admin') {
            return true;
        }

        $institutionId = (int) $user->getInstitutionId();
        $ownerId = (int) ($examSession->subject?->created_by ?? $examSession->created_by);

        return $ownerId === $institutionId;
    }

    protected function authorizeSessionAccess(ExamSession $examSession): void
    {
        if (!$this->canAccessSession($examSession)) {
            abort(403, 'Akses Ditolak.');
        }
    }

    protected function validateOwnedRelations(int $subjectId, int $examTypeId, ?int $examPackageId): ?string
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        if (!$this->getAccessibleSubjects()->contains('id', $subjectId)) {
            return 'Akses Ditolak. Anda tidak memiliki akses ke mata pelajaran ini.';
        }

        $validType = ExamType::where('id', $examTypeId)
            ->when($user->role !== 'super_admin', fn ($q) => $q->where('created_by', $institutionId))
            ->exists();

        if (!$validType) {
            return 'Jenis ujian tidak valid untuk lembaga Anda.';
        }

        if ($examPackageId) {
            $validPackage = ExamPackage::where('id', $examPackageId)
                ->where('subject_id', $subjectId)
                ->exists();

            if (!$validPackage) {
                return 'Paket soal yang dipilih tidak sesuai dengan mata pelajaran jadwal ini.';
            }
        }

        return null;
    }

    /**
     * Display a listing of exam sessions with filters, sorting, and per-page pagination.
     */
    public function index(Request $request)
    {
        $subjects = $this->getAccessibleSubjects();
        $subjectIds = $subjects->pluck('id');

        $query = ExamSession::query()
            ->whereIn('subject_id', $subjectIds)
            ->with(['subject', 'examPackage'])
            ->withCount('attempts');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('target_kelas')) {
            $query->where('target_kelas', $request->target_kelas);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('token', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('subject', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $subjectNameSubquery = Subject::withoutGlobalScopes()
            ->select('name')
            ->whereColumn('subjects.id', 'exam_sessions.subject_id')
            ->limit(1);

        $sort = $request->get('sort', 'start_asc');
        switch ($sort) {
            case 'start_desc':
                $query->orderBy('start_time', 'desc');
                break;
            case 'subject_asc':
                $query->orderBy($subjectNameSubquery, 'asc')->orderBy('start_time', 'asc');
                break;
            case 'subject_desc':
                $query->orderBy($subjectNameSubquery, 'desc')->orderBy('start_time', 'asc');
                break;
            case 'title_asc':
                $query->orderBy('title', 'asc')->orderBy('start_time', 'asc');
                break;
            case 'latest':
                $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
                break;
            case 'start_asc':
            default:
                $sort = 'start_asc';
                $query->orderBy('start_time', 'asc');
                break;
        }

        $perPage = in_array((int) $request->get('per_page', 10), [10, 20, 50, 100], true)
            ? (int) $request->get('per_page', 10)
            : 10;

        $examSessions = $query->paginate($perPage)->withQueryString();
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_session.index', compact(
            'examSessions',
            'subjects',
            'baseRoute',
            'sort',
            'perPage'
        ));
    }

    public function create()
    {
        $subjects = $this->getAccessibleSubjects();
        $examTypes = $this->getActiveExamTypes();
        $packages = ExamPackage::whereIn('subject_id', $subjects->pluck('id'))
            ->orderBy('name')
            ->get();
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_session.create', compact('subjects', 'packages', 'examTypes', 'baseRoute'));
    }

    public function store(StoreExamSessionRequest $request)
    {
        $packageId = $request->filled('exam_package_id') ? (int) $request->exam_package_id : null;
        if ($error = $this->validateOwnedRelations((int) $request->subject_id, (int) $request->exam_type_id, $packageId)) {
            return back()->withInput()->with('error', $error);
        }

        $examType = ExamType::findOrFail($request->exam_type_id);
        $data = $request->validated();
        $data['title'] = $examType->name;
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $data['show_score'] = $request->boolean('show_score');
        $data['token'] = strtoupper(Str::random(5));
        $data['created_by'] = auth()->user()->getInstitutionId();

        ExamSession::create($data);

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Jadwal ujian berhasil ditambahkan.');
    }

    public function edit(ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        $subjects = $this->getAccessibleSubjects();
        $examTypes = $this->getActiveExamTypes();
        $packages = ExamPackage::where('subject_id', $examSession->subject_id)
            ->orderBy('name')
            ->get();
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_session.edit', compact('examSession', 'subjects', 'packages', 'examTypes', 'baseRoute'));
    }

    public function update(UpdateExamSessionRequest $request, ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        // Subject is locked on edit so existing attempts and package selections stay consistent.
        $subjectId = (int) $examSession->subject_id;
        $packageId = $request->filled('exam_package_id') ? (int) $request->exam_package_id : null;

        if ($error = $this->validateOwnedRelations($subjectId, (int) $request->exam_type_id, $packageId)) {
            return back()->withInput()->with('error', $error);
        }

        $examType = ExamType::findOrFail($request->exam_type_id);
        $data = $request->validated();
        $data['subject_id'] = $subjectId;
        $data['title'] = $examType->name;
        $data['is_active'] = $request->boolean('is_active');
        $data['show_score'] = $request->boolean('show_score');

        $examSession->update($data);

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Jadwal ujian berhasil diperbarui.');
    }

    public function destroy(ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        if ($examSession->attempts()->exists()) {
            return redirect()->route($this->getBaseRoute() . '.index')
                ->with('error', 'Jadwal ujian tidak dapat dihapus karena sudah memiliki riwayat/nilai peserta.');
        }

        $examSession->delete();

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Jadwal ujian berhasil dihapus.');
    }

    public function regenerateToken(ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        $examSession->token = strtoupper(Str::random(5));
        $examSession->save();

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Token ujian berhasil diperbarui.');
    }

    public function bulkRegenerateToken(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:exam_sessions,id',
        ]);

        $sessions = ExamSession::with('subject')->whereIn('id', $request->ids)->get();
        $count = 0;

        foreach ($sessions as $session) {
            if ($this->canAccessSession($session)) {
                $session->token = strtoupper(Str::random(5));
                $session->save();
                $count++;
            }
        }

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', "$count token ujian berhasil diperbarui masal.");
    }

    public function assignProctors(ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        $baseRoute = $this->getBaseRoute();
        $institutionId = auth()->user()->getInstitutionId();
        $teachers = User::where('role', 'pengajar')->where('created_by', $institutionId)->orderBy('name')->get();
        $rooms = ExamRoom::where('created_by', $institutionId)->orderBy('name')->get();
        $assignments = $examSession->proctors()->get();

        return view('admin.exam_session.assign_proctors', compact('examSession', 'baseRoute', 'teachers', 'rooms', 'assignments'));
    }

    public function storeProctors(Request $request, ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        $request->validate([
            'assignments' => 'nullable|array',
            'assignments.*.user_id' => 'required|integer|exists:users,id',
            'assignments.*.exam_room_id' => 'required|integer|exists:exam_rooms,id',
        ]);

        $institutionId = (int) auth()->user()->getInstitutionId();
        $allowedTeacherIds = User::whereIn('role', ['pengajar', 'proctor'])
            ->where('created_by', $institutionId)
            ->pluck('id')
            ->flip();
        $allowedRoomIds = ExamRoom::where('created_by', $institutionId)
            ->pluck('id')
            ->flip();

        $examSession->proctors()->detach();

        $seenPairs = [];
        foreach ($request->input('assignments', []) as $assignment) {
            $userId = (int) ($assignment['user_id'] ?? 0);
            $roomId = (int) ($assignment['exam_room_id'] ?? 0);

            if (!isset($allowedTeacherIds[$userId]) || !isset($allowedRoomIds[$roomId])) {
                continue;
            }

            $pairKey = $userId . '-' . $roomId;
            if (isset($seenPairs[$pairKey])) {
                continue;
            }
            $seenPairs[$pairKey] = true;

            $examSession->proctors()->attach($userId, ['exam_room_id' => $roomId]);
        }

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Pengawas berhasil ditugaskan.');
    }

    public function duplicate(ExamSession $examSession)
    {
        $this->authorizeSessionAccess($examSession);

        $examSession->load('proctors');

        $newSession = $examSession->replicate();
        $newSession->title = $newSession->title . ' (Copy)';
        $newSession->token = strtoupper(Str::random(5));
        $newSession->created_by = auth()->user()->getInstitutionId();
        $newSession->save();

        if ($examSession->proctors->isNotEmpty()) {
            $proctorAttachments = [];
            foreach ($examSession->proctors as $proctor) {
                $proctorAttachments[$proctor->id] = ['exam_room_id' => $proctor->pivot->exam_room_id];
            }
            $newSession->proctors()->attach($proctorAttachments);
        }

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Jadwal ujian berhasil diduplikasi. Silakan edit target kelas atau informasi lainnya pada jadwal baru ini.');
    }
}
