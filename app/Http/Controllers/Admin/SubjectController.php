<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * Ensure current user owns the target subject within their institution.
     */
    protected function authorizeSubjectAccess(Subject $subject): int
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        if ($user->role !== 'super_admin' && (int) $subject->created_by !== $institutionId) {
            abort(403, 'Unauthorized access.');
        }

        return $user->role === 'super_admin'
            ? (int) ($subject->created_by ?: $institutionId)
            : $institutionId;
    }

    /**
     * Build filtered subjects query shared by index and exportPdf.
     */
    protected function buildFilteredSubjectsQuery(Request $request)
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        $query = Subject::withoutGlobalScope('created_by')
            ->with([
                'teachers' => fn ($q) => $q->where('role', 'pengajar')->orderByRaw('LOWER(name) ASC'),
            ]);

        if ($user->role !== 'super_admin') {
            $query->where('created_by', $institutionId);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->orderByRaw('LOWER(name) ASC');
    }

    /**
     * Check whether subject is referenced by questions or exam sessions.
     */
    protected function isSubjectInUse(int $subjectId): bool
    {
        if (Schema::hasTable('exam_sessions') && ExamSession::where('subject_id', $subjectId)->exists()) {
            return true;
        }

        if (Schema::hasTable('questions') && Question::withoutGlobalScope('created_by')->where('subject_id', $subjectId)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $subjects = $this->buildFilteredSubjectsQuery($request)->get();

        return view('admin.subject.index', compact('subjects'));
    }

    /**
     * Printable F4 PDF view for subjects list.
     */
    public function exportPdf(Request $request)
    {
        $subjects = $this->buildFilteredSubjectsQuery($request)->get();
        $institution = Institution::where('user_id', (int) auth()->user()->getInstitutionId())->first();

        return view('admin.subject.export_pdf', compact('subjects', 'institution'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.subject.create');
    }

    /**
     * Store a newly created resource in storage (supports generating per-grade subjects at once).
     */
    public function store(Request $request)
    {
        $institutionId = (int) auth()->user()->getInstitutionId();
        $baseCode = strtoupper(trim((string) $request->input('code', '')));
        $baseName = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')));
        $kkm = $request->input('kkm') !== null && $request->input('kkm') !== '' ? (int) $request->input('kkm') : 75;
        $levels = array_values(array_filter(array_map(
            fn ($lvl) => trim((string) $lvl),
            (array) $request->input('levels', [])
        )));

        $request->merge([
            'code' => $baseCode,
            'name' => $baseName,
        ]);

        if (!empty($levels)) {
            $request->validate([
                'code' => ['required', 'string', 'max:15'],
                'name' => ['required', 'string', 'max:230'],
                'kkm' => ['nullable', 'integer', 'min:0', 'max:100'],
                'levels' => ['array'],
                'levels.*' => ['string', 'max:10'],
            ]);

            $createdNames = [];
            $skippedCodes = [];

            DB::transaction(function () use ($levels, $baseCode, $baseName, $kkm, $institutionId, &$createdNames, &$skippedCodes) {
                foreach ($levels as $level) {
                    $cleanLevel = preg_replace('/[^A-Za-z0-9]/', '', $level);
                    if ($cleanLevel === '') {
                        continue;
                    }

                    $targetCode = substr($baseCode, 0, max(1, 20 - strlen($cleanLevel) - 1)) . '-' . strtoupper($cleanLevel);
                    $targetName = "{$baseName} Kelas {$level}";

                    $exists = Subject::withoutGlobalScope('created_by')
                        ->where('created_by', $institutionId)
                        ->whereRaw('LOWER(code) = ?', [mb_strtolower($targetCode)])
                        ->exists();

                    if ($exists) {
                        $skippedCodes[] = $targetCode;
                        continue;
                    }

                    Subject::withoutGlobalScope('created_by')->create([
                        'code' => $targetCode,
                        'name' => $targetName,
                        'kkm' => $kkm,
                        'created_by' => $institutionId,
                    ]);

                    $createdNames[] = $targetName;
                }
            });

            if (empty($createdNames)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['code' => 'Semua kode mapel per tingkat (' . implode(', ', $skippedCodes) . ') sudah terdaftar.']);
            }

            $msg = count($createdNames) . ' Mata Pelajaran per tingkat berhasil ditambahkan: ' . implode(', ', $createdNames) . '.';
            if (!empty($skippedCodes)) {
                $msg .= ' Dilewati (sudah ada): ' . implode(', ', $skippedCodes) . '.';
            }

            return redirect()->route('admin.subject.index')->with('success', $msg);
        }

        $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('subjects')->where(function ($query) use ($institutionId) {
                    return $query->where('created_by', $institutionId);
                }),
            ],
            'name' => 'required|string|max:255',
            'kkm' => 'nullable|integer|min:0|max:100',
        ]);

        Subject::withoutGlobalScope('created_by')->create([
            'code' => $baseCode,
            'name' => $baseName,
            'kkm' => $kkm,
            'created_by' => $institutionId,
        ]);

        return redirect()->route('admin.subject.index')->with('success', 'Mata Pelajaran berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Subject $subject)
    {
        return redirect()->route('admin.subject.edit', $subject->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Subject $subject)
    {
        $this->authorizeSubjectAccess($subject);

        return view('admin.subject.edit', compact('subject'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Subject $subject)
    {
        $institutionId = $this->authorizeSubjectAccess($subject);

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
            'name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name', ''))),
        ]);

        $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('subjects')->where(function ($query) use ($institutionId) {
                    return $query->where('created_by', $institutionId);
                })->ignore($subject->id),
            ],
            'name' => 'required|string|max:255',
            'kkm' => 'nullable|integer|min:0|max:100',
        ]);

        $subject->update([
            'code' => $request->code,
            'name' => $request->name,
            'kkm' => $request->input('kkm') !== null && $request->input('kkm') !== '' ? (int) $request->kkm : 75,
        ]);

        return redirect()->route('admin.subject.index')->with('success', 'Mata Pelajaran berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Subject $subject)
    {
        $this->authorizeSubjectAccess($subject);

        if ($this->isSubjectInUse($subject->id)) {
            return redirect()->back()->with('error', 'Gagal hapus. Mata pelajaran masih digunakan oleh bank soal atau jadwal ujian.');
        }

        DB::transaction(function () use ($subject) {
            $subject->teachers()->detach();
            $subject->delete();
        });

        return redirect()->route('admin.subject.index')->with('success', 'Mata Pelajaran berhasil dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => [
                'integer',
                Rule::exists('subjects', 'id')->where(function ($query) use ($user, $institutionId) {
                    if ($user->role !== 'super_admin') {
                        $query->where('created_by', $institutionId);
                    }
                }),
            ],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deletedCount = 0;
        $skippedNames = [];

        DB::transaction(function () use ($ids, &$deletedCount, &$skippedNames) {
            $subjects = Subject::withoutGlobalScope('created_by')->whereIn('id', $ids)->get();
            foreach ($subjects as $subject) {
                if ($this->isSubjectInUse($subject->id)) {
                    $skippedNames[] = $subject->name;
                    continue;
                }
                $subject->teachers()->detach();
                $subject->delete();
                $deletedCount++;
            }
        });

        if ($deletedCount === 0 && !empty($skippedNames)) {
            return redirect()->back()->with('error', 'Tidak ada mapel yang dihapus karena masih digunakan soal/jadwal ujian: ' . implode(', ', $skippedNames));
        }

        $msg = "{$deletedCount} mata pelajaran berhasil dihapus.";
        if (!empty($skippedNames)) {
            $msg .= ' Dilewati (masih dipakai): ' . implode(', ', $skippedNames);
        }

        return redirect()->back()->with('success', $msg);
    }
}
