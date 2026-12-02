<?php

namespace App\Http\Controllers\Admin;

use App\Exports\TeacherTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\TeachersImport;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Maatwebsite\Excel\Facades\Excel;

class TeacherController extends Controller
{
    /**
     * Find a teacher ('pengajar') owned by the current institution.
     */
    protected function findOwnedTeacher(string $id): User
    {
        $user = auth()->user();
        $query = User::where('role', 'pengajar');

        if ($user->role !== 'super_admin') {
            $query->where('created_by', (int) $user->getInstitutionId());
        }

        return $query->findOrFail($id);
    }

    /**
     * Get subjects scoped to the given institution ID, sorted A-Z.
     */
    protected function getInstitutionSubjects(int $institutionId)
    {
        return Subject::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->orderBy('name')
            ->get();
    }

    /**
     * Validation rule ensuring subject IDs belong to the current institution.
     */
    protected function scopedSubjectRule(int $institutionId)
    {
        return Rule::exists('subjects', 'id')->where(
            fn ($query) => $query->where('created_by', $institutionId)
        );
    }

    /**
     * Build filtered teachers query & summary stats shared by index and exportPdf.
     */
    protected function buildFilteredTeachersData(Request $request): array
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        $baseQuery = User::where('role', 'pengajar');
        if ($user->role !== 'super_admin') {
            $baseQuery->where('created_by', $institutionId);
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('status', 'active')->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'suspended' => (clone $baseQuery)->where('status', 'suspended')->count(),
        ];

        $query = (clone $baseQuery)
            ->with([
                'subjects' => fn ($q) => $q->withoutGlobalScope('created_by')->orderBy('name'),
            ])
            ->withCount('proctorAssignments');

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('subject_id')) {
            $subjectId = (int) $request->subject_id;
            $query->whereHas('subjects', function ($q) use ($subjectId) {
                $q->withoutGlobalScope('created_by')->where('subjects.id', $subjectId);
            });
        }

        $sort = $request->input('sort', 'name_asc');
        if ($sort === 'latest') {
            $query->latest();
        } else {
            $query->orderByRaw('LOWER(name) ASC');
        }

        return compact('query', 'stats', 'institutionId', 'user');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = $this->buildFilteredTeachersData($request);
        $query = $data['query'];
        $stats = $data['stats'];
        $user = $data['user'];
        $institutionId = $data['institutionId'];

        $perPage = in_array((int) $request->input('per_page', 25), [10, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $teachers = $query->paginate($perPage)->appends($request->query());
        $subjects = $user->role === 'super_admin'
            ? Subject::withoutGlobalScope('created_by')->orderBy('name')->get()
            : $this->getInstitutionSubjects($institutionId);

        return view('admin.teacher.index', compact('teachers', 'subjects', 'stats'));
    }

    /**
     * Printable F4 PDF view for teachers list.
     */
    public function exportPdf(Request $request)
    {
        $data = $this->buildFilteredTeachersData($request);
        $teachers = $data['query']->get();
        $stats = $data['stats'];
        $institution = Institution::where('user_id', $data['institutionId'])->first();

        return view('admin.teacher.export_pdf', compact('teachers', 'stats', 'institution'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $institutionId = (int) auth()->user()->getInstitutionId();
        $subjects = $this->getInstitutionSubjects($institutionId);

        return view('admin.teacher.create', compact('subjects'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $institutionId = (int) auth()->user()->getInstitutionId();
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => [$this->scopedSubjectRule($institutionId)],
        ], [
            'subjects.required' => 'Pilih minimal satu mata pelajaran.',
        ]);

        DB::transaction(function () use ($request, $institutionId) {
            $teacher = User::create([
                'name' => trim($request->name),
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'pengajar',
                'status' => 'active',
                'created_by' => $institutionId,
            ]);

            $teacher->subjects()->sync($request->subjects);
        });

        return redirect()->route('admin.teacher.index')
            ->with('success', 'Guru berhasil ditambahkan beserta mata pelajaran yang diampu.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('admin.teacher.edit', $id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $teacher->load(['subjects' => fn ($q) => $q->withoutGlobalScope('created_by')]);

        $institutionId = (int) ($teacher->created_by ?: auth()->user()->getInstitutionId());
        $subjects = $this->getInstitutionSubjects($institutionId);

        return view('admin.teacher.edit', compact('teacher', 'subjects'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $institutionId = (int) ($teacher->created_by ?: auth()->user()->getInstitutionId());

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,' . $teacher->id],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => [$this->scopedSubjectRule($institutionId)],
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['confirmed', Rules\Password::defaults()];
        }

        $request->validate($rules, [
            'subjects.required' => 'Pilih minimal satu mata pelajaran.',
        ]);

        DB::transaction(function () use ($request, $teacher) {
            $teacher->name = trim($request->name);
            $teacher->email = $request->email;

            if ($request->filled('password')) {
                $teacher->password = Hash::make($request->password);
            }

            $teacher->save();
            $teacher->subjects()->sync($request->subjects);
        });

        return redirect()->route('admin.teacher.index')
            ->with('success', 'Data Guru dan mata pelajaran berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);

        DB::transaction(function () use ($teacher) {
            $teacher->subjects()->detach();
            $teacher->proctorAssignments()->detach();
            $teacher->delete();
        });

        return redirect()->route('admin.teacher.index')->with('success', 'Guru berhasil dihapus.');
    }

    public function approve(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $teacher->update(['status' => 'active']);

        return redirect()->back()->with('success', 'Akun guru berhasil disetujui dan diaktifkan.');
    }

    public function suspend(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $teacher->update(['status' => 'suspended']);

        return redirect()->back()->with('success', 'Akun guru berhasil dinonaktifkan (suspend).');
    }

    public function activate(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $teacher->update(['status' => 'active']);

        return redirect()->back()->with('success', 'Akun guru berhasil diaktifkan kembali.');
    }

    public function resetPassword(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $teacher->update([
            'password' => Hash::make('12345678'),
        ]);

        return redirect()->back()->with('success', "Password akun guru {$teacher->name} berhasil direset menjadi: 12345678");
    }

    /**
     * Validate and return owned teacher IDs for bulk actions.
     */
    protected function validateBulkTeacherIds(Request $request): array
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($user, $institutionId) {
                    $query->where('role', 'pengajar');
                    if ($user->role !== 'super_admin') {
                        $query->where('created_by', $institutionId);
                    }
                }),
            ],
        ]);

        return array_values(array_unique(array_map('intval', $validated['ids'])));
    }

    public function bulkResetPassword(Request $request)
    {
        $ids = $this->validateBulkTeacherIds($request);

        DB::transaction(function () use ($ids) {
            User::whereIn('id', $ids)->update([
                'password' => Hash::make('12345678'),
            ]);
        });

        return redirect()->back()->with('success', count($ids) . ' akun guru berhasil direset passwordnya menjadi: 12345678');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $this->validateBulkTeacherIds($request);

        DB::transaction(function () use ($ids) {
            DB::table('subject_user')->whereIn('user_id', $ids)->delete();
            DB::table('exam_session_proctors')->whereIn('user_id', $ids)->delete();
            User::whereIn('id', $ids)->delete();
        });

        return redirect()->back()->with('success', count($ids) . ' akun guru berhasil dihapus.');
    }

    public function assignProctor(string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $institutionId = (int) ($teacher->created_by ?: auth()->user()->getInstitutionId());

        $sessions = ExamSession::with('subject')
            ->where('created_by', $institutionId)
            ->where('is_active', true)
            ->orderBy('start_time', 'asc')
            ->get();

        $rooms = ExamRoom::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->orderBy('name')
            ->get();

        $assignments = $teacher->proctorAssignments()->get();

        return view('admin.teacher.assign_proctor', compact('teacher', 'sessions', 'rooms', 'assignments'));
    }

    public function storeProctor(Request $request, string $id)
    {
        $teacher = $this->findOwnedTeacher($id);
        $institutionId = (int) ($teacher->created_by ?: auth()->user()->getInstitutionId());

        $request->validate([
            'assignments' => ['nullable', 'array'],
            'assignments.*.exam_session_id' => [
                'required',
                Rule::exists('exam_sessions', 'id')->where(
                    fn ($query) => $query->where('created_by', $institutionId)
                ),
            ],
            'assignments.*.exam_room_id' => [
                'required',
                Rule::exists('exam_rooms', 'id')->where(
                    fn ($query) => $query->where('created_by', $institutionId)
                ),
            ],
        ]);

        DB::transaction(function () use ($request, $teacher) {
            $teacher->proctorAssignments()->detach();

            $seenPairs = [];
            foreach ($request->input('assignments', []) as $assignment) {
                $sessionId = (int) $assignment['exam_session_id'];
                $roomId = (int) $assignment['exam_room_id'];
                $pairKey = "{$sessionId}-{$roomId}";

                if (isset($seenPairs[$pairKey])) {
                    continue;
                }
                $seenPairs[$pairKey] = true;

                $teacher->proctorAssignments()->attach($sessionId, ['exam_room_id' => $roomId]);
            }
        });

        return redirect()->route('admin.teacher.index')->with('success', 'Penugasan pengawas berhasil disimpan.');
    }

    public function import(Request $request)
    {
        set_time_limit(0);

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        try {
            $importer = new TeachersImport();
            Excel::import($importer, $request->file('file'));

            $msg = "Import Selesai. {$importer->importedCount} guru baru berhasil ditambahkan.";

            if (count($importer->skippedErrors) > 0) {
                $msg .= ' WARNING: ' . implode('; ', $importer->skippedErrors);
            }

            if (count($importer->duplicates) > 0) {
                $duplicateList = implode(', ', array_slice($importer->duplicates, 0, 5));
                if (count($importer->duplicates) > 5) {
                    $duplicateList .= ', dan ' . (count($importer->duplicates) - 5) . ' lainnya';
                }
                $msg .= ' INFO: ' . count($importer->duplicates) . ' data diperbarui: ' . $duplicateList;
            }

            $alertType = (count($importer->skippedErrors) > 0) ? 'warning' : 'success';

            return redirect()->back()->with($alertType, $msg);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal import data: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new TeacherTemplateExport, 'template_guru.xlsx');
    }
}
