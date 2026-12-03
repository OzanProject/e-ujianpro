<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExamPackageRequest;
use App\Http\Requests\UpdateExamPackageRequest;
use App\Models\ExamPackage;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Tag;
use Illuminate\Http\Request;

class ExamPackageController extends Controller
{
    protected function getBaseRoute(): string
    {
        return auth()->user()->role === 'pengajar' ? 'pengajar.exam_package' : 'admin.exam_package';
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

    protected function authorizeSubjectAccess(int $subjectId): bool
    {
        return $this->getAccessibleSubjects()->contains('id', $subjectId);
    }

    protected function authorizePackageAccess(ExamPackage $examPackage): void
    {
        $user = auth()->user();

        if ($user->role === 'pengajar') {
            if (!$user->subjects()->where('subjects.id', $examPackage->subject_id)->exists()) {
                abort(403, 'Akses Ditolak.');
            }

            return;
        }

        if ($user->role !== 'super_admin') {
            $institutionId = (int) $user->getInstitutionId();
            $ownerId = (int) ($examPackage->subject?->created_by ?? $examPackage->created_by);

            if ($ownerId !== $institutionId) {
                abort(403, 'Akses Ditolak.');
            }
        }
    }

    /**
     * Display a listing of exam packages with filtering, sorting, and per-page pagination.
     */
    public function index(Request $request)
    {
        $subjects = $this->getAccessibleSubjects();
        $subjectIds = $subjects->pluck('id');

        $query = ExamPackage::query()
            ->whereIn('subject_id', $subjectIds)
            ->with('subject')
            ->withCount(['questions', 'examSessions']);

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('subject', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $subjectNameSubquery = Subject::withoutGlobalScopes()
            ->select('name')
            ->whereColumn('subjects.id', 'exam_packages.subject_id')
            ->limit(1);

        $sort = $request->get('sort', 'subject_asc');
        switch ($sort) {
            case 'subject_desc':
                $query->orderBy($subjectNameSubquery, 'desc')->orderBy('name', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'questions_desc':
                $query->orderBy('questions_count', 'desc')->orderBy('name', 'asc');
                break;
            case 'questions_asc':
                $query->orderBy('questions_count', 'asc')->orderBy('name', 'asc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
                break;
            case 'latest':
                $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
                break;
            case 'subject_asc':
            default:
                $sort = 'subject_asc';
                $query->orderBy($subjectNameSubquery, 'asc')->orderBy('name', 'asc');
                break;
        }

        $perPage = in_array((int) $request->get('per_page', 10), [10, 20, 50, 100], true)
            ? (int) $request->get('per_page', 10)
            : 10;

        $packages = $query->paginate($perPage)->withQueryString();

        // Aggregate bank question counts in one query instead of N+1 per package.
        $questionCountsBySubject = Question::whereIn('subject_id', $subjectIds)
            ->selectRaw('subject_id, COUNT(*) as total')
            ->groupBy('subject_id')
            ->pluck('total', 'subject_id');

        foreach ($packages as $package) {
            $package->available_questions_count = (int) ($questionCountsBySubject[$package->subject_id] ?? 0);
        }

        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_package.index', compact(
            'packages',
            'subjects',
            'baseRoute',
            'sort',
            'perPage'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $subjects = $this->getAccessibleSubjects();
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_package.create', compact('subjects', 'baseRoute'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExamPackageRequest $request)
    {
        if (!$this->authorizeSubjectAccess((int) $request->subject_id)) {
            return back()->withInput()->with('error', 'Akses Ditolak. Anda tidak dapat membuat paket untuk mata pelajaran ini.');
        }

        $data = $request->validated();
        $data['created_by'] = auth()->user()->getInstitutionId();
        $package = ExamPackage::create($data);

        return redirect()->route($this->getBaseRoute() . '.show', $package->id)
            ->with('success', 'Paket soal berhasil dibuat. Silakan tambahkan soal.');
    }

    /**
     * Display the specified resource. Using this to Assign Questions.
     */
    public function show(Request $request, ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        $examPackage->load(['subject', 'questions:id']);

        $user = auth()->user();
        $query = Question::where('subject_id', $examPackage->subject_id)
            ->with('options');
        if ($user->role === 'pengajar') {
            $user->scopeQuestionQueryForTeacher($query);
        }

        if ($request->filled('q')) {
            $query->where('content', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('tag_id')) {
            if ($request->tag_id === 'untagged') {
                $query->doesntHave('tags');
            } else {
                $query->whereHas('tags', function ($q) use ($request) {
                    $q->where('tags.id', $request->tag_id);
                });
            }
        }

        // Limit to 200 to keep rendering fast, while visible_question_ids preserves hidden selections on save.
        $questions = $query->latest()->limit(200)->get();
        $assignedTagIds = $user->assignedTagIds();
        $tags = !empty($assignedTagIds)
            ? $user->tags()->orderBy('name')->get()
            : Tag::orderBy('name')->get();
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_package.show', compact('examPackage', 'questions', 'tags', 'baseRoute'));
    }

    /**
     * Sync questions to the package without clobbering questions hidden by active filters.
     */
    public function assignQuestions(Request $request, ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        $request->validate([
            'questions' => 'nullable|array',
            'questions.*' => 'integer|exists:questions,id',
            'visible_question_ids' => 'nullable|array',
            'visible_question_ids.*' => 'integer',
            'has_visible_scope' => 'nullable|boolean',
        ]);

        $selectedQuery = Question::where('subject_id', $examPackage->subject_id)
            ->whereIn('id', $request->input('questions', []));
        if (auth()->user()->role === 'pengajar') {
            auth()->user()->scopeQuestionQueryForTeacher($selectedQuery);
        }
        $selectedIds = $selectedQuery
            ->pluck('id')
            ->all();

        if ($request->boolean('has_visible_scope')) {
            $visibleIds = array_map('intval', $request->input('visible_question_ids', []));
            $preservedIds = $visibleIds
                ? $examPackage->questions()->whereNotIn('questions.id', $visibleIds)->pluck('questions.id')->all()
                : $examPackage->questions()->pluck('questions.id')->all();

            $examPackage->questions()->sync(array_values(array_unique(array_merge($preservedIds, $selectedIds))));
        } else {
            $examPackage->questions()->sync($selectedIds);
        }

        return redirect()->back()->with('success', 'Daftar soal dalam paket berhasil diperbarui.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        $subjects = $this->getAccessibleSubjects();
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_package.edit', compact('examPackage', 'subjects', 'baseRoute'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExamPackageRequest $request, ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        if (!$this->authorizeSubjectAccess((int) $request->subject_id)) {
            return back()->withInput()->with('error', 'Akses Ditolak. Anda tidak dapat mengubah paket ke mata pelajaran ini.');
        }

        $subjectChanged = (int) $examPackage->subject_id !== (int) $request->subject_id;
        $examPackage->update($request->validated());

        if ($subjectChanged) {
            $examPackage->questions()->detach();
        }

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Paket soal berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        if ($examPackage->examSessions()->exists()) {
            return redirect()->route($this->getBaseRoute() . '.index')
                ->with('error', 'Paket soal tidak dapat dihapus karena masih digunakan pada sesi ujian.');
        }

        $examPackage->questions()->detach();
        $examPackage->delete();

        return redirect()->route($this->getBaseRoute() . '.index')
            ->with('success', 'Paket soal berhasil dihapus.');
    }

    /**
     * Generate random questions for the package.
     */
    public function generateRandomQuestions(Request $request, ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        $request->validate([
            'count' => 'required|integer|min:1',
            'type' => 'nullable|string|in:all,multiple_choice,multiple_choice_complex,boolean_grid,matching,essay',
        ]);

        $query = Question::where('subject_id', $examPackage->subject_id);
        if (auth()->user()->role === 'pengajar') {
            auth()->user()->scopeQuestionQueryForTeacher($query);
        }

        if ($request->type && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $availableCount = $query->count();
        $limit = min((int) $request->count, $availableCount);

        if ($limit <= 0) {
            return redirect()->back()->with('error', 'Tidak ada soal tersedia untuk kriteria yang dipilih.');
        }

        $randomQuestions = $query->inRandomOrder()->limit($limit)->pluck('id');
        $examPackage->questions()->sync($randomQuestions);

        return redirect()->back()->with('success', "Berhasil menambahkan $limit soal acak ke paket.");
    }

    /**
     * Sync all questions from the Bank Soal (subject) to this package.
     */
    public function syncAll(Request $request, ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        $query = Question::where('subject_id', $examPackage->subject_id);
        if (auth()->user()->role === 'pengajar') {
            auth()->user()->scopeQuestionQueryForTeacher($query);
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->where('name', trim($request->tag));
            });
        }

        $questionsToSync = $query->pluck('id');

        if ($questionsToSync->isEmpty()) {
            return back()->with('error', 'Tidak ada soal yang ditemukan untuk sinkronisasi.');
        }

        if ($request->filled('tag')) {
            $examPackage->questions()->syncWithoutDetaching($questionsToSync);
            $msg = 'Berhasil menarik soal dengan tag "' . $request->tag . '" ke paket ini.';
        } else {
            $examPackage->questions()->sync($questionsToSync);
            $msg = 'Berhasil mensinkronkan semua soal dari Bank Soal ke paket ini.';
        }

        return back()->with('success', $msg);
    }

    public function preview(ExamPackage $examPackage)
    {
        $this->authorizePackageAccess($examPackage);

        $examPackage->load(['subject', 'questions.options']);
        $baseRoute = $this->getBaseRoute();

        return view('admin.exam_package.preview', compact('examPackage', 'baseRoute'));
    }
}
