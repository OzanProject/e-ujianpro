<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use App\Models\Student;
use App\Models\StudentGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentGroupController extends Controller
{
    /**
     * Ensure current user owns the target student group within their institution.
     */
    protected function authorizeGroupAccess(StudentGroup $studentGroup): int
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        if ($user->role !== 'super_admin' && (int) $studentGroup->created_by !== $institutionId) {
            abort(403, 'Unauthorized access.');
        }

        return $user->role === 'super_admin'
            ? (int) ($studentGroup->created_by ?: $institutionId)
            : $institutionId;
    }

    /**
     * Link existing students in the institution whose kelas matches the group name (case-insensitive)
     * and who do not yet belong to any group.
     */
    protected function attachMatchingUnlinkedStudents(StudentGroup $group, int $institutionId): int
    {
        $targetKey = StudentGroup::normalizeComparisonKey($group->name);
        if ($targetKey === '') {
            return 0;
        }

        $placeholderGroupIds = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->get(['id', 'name'])
            ->filter(fn ($g) => StudentGroup::isPlaceholderName($g->name))
            ->pluck('id')
            ->all();

        $matchingIds = Student::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->where(function ($query) use ($placeholderGroupIds) {
                $query->whereNull('student_group_id');
                if (!empty($placeholderGroupIds)) {
                    $query->orWhereIn('student_group_id', $placeholderGroupIds);
                }
            })
            ->get(['id', 'kelas'])
            ->filter(fn ($s) => !StudentGroup::isPlaceholderName($s->kelas)
                && StudentGroup::normalizeComparisonKey($s->kelas) === $targetKey)
            ->pluck('id');

        if ($matchingIds->isEmpty()) {
            return 0;
        }

        return Student::withoutGlobalScope('created_by')
            ->whereIn('id', $matchingIds)
            ->update([
                'student_group_id' => $group->id,
                'kelas' => $group->name,
            ]);
    }

    /**
     * Build sorted group summary dataset shared by index and exportPdf.
     */
    protected function buildGroupReportData(): array
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        if ($user->role !== 'super_admin' && StudentGroup::hasUnsyncedStudentsForInstitution($institutionId)) {
            StudentGroup::syncFromStudentsForInstitution($institutionId);
        }

        $groupsQuery = StudentGroup::withCount([
            'students',
            'students as male_count' => fn ($q) => $q->whereRaw("UPPER(TRIM(COALESCE(gender, ''))) = 'L'"),
            'students as female_count' => fn ($q) => $q->whereRaw("UPPER(TRIM(COALESCE(gender, ''))) = 'P'"),
        ]);
        if ($user->role !== 'super_admin') {
            $groupsQuery->where('created_by', $institutionId);
        }

        $groups = StudentGroup::sortCollection($groupsQuery->get());

        $summary = [
            'total_groups' => $groups->count(),
            'total_male' => (int) $groups->sum('male_count'),
            'total_female' => (int) $groups->sum('female_count'),
            'total_students' => (int) $groups->sum('students_count'),
        ];

        $unassignedQuery = Student::withoutGlobalScope('created_by')->whereNull('student_group_id');
        if ($user->role !== 'super_admin') {
            $unassignedQuery->where('created_by', $institutionId);
        }
        $unassignedStudentsCount = $unassignedQuery->count();

        return compact('groups', 'summary', 'unassignedStudentsCount');
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();
        $data = $this->buildGroupReportData();
        $groups = $data['groups'];
        $summary = $data['summary'];
        $unassignedStudentsCount = $data['unassignedStudentsCount'];

        $unsyncedStudentsCount = 0;
        $unsyncedClasses = collect();
        $studentsMissingKelasCount = 0;

        if ($user->role === 'super_admin') {
            $unsyncedStudents = Student::withoutGlobalScope('created_by')
                ->whereNull('student_group_id')
                ->whereNotNull('kelas')
                ->whereRaw("TRIM(kelas) != ''")
                ->get(['id', 'kelas']);

            $unsyncedStudentsCount = $unsyncedStudents->count();
            $unsyncedClasses = $unsyncedStudents
                ->pluck('kelas')
                ->map(fn ($k) => trim(preg_replace('/\s+/', ' ', (string) $k)))
                ->filter()
                ->unique(fn ($k) => mb_strtolower($k))
                ->values();

            $studentsMissingKelasCount = Student::withoutGlobalScope('created_by')
                ->whereNotNull('student_group_id')
                ->where(function ($q) {
                    $q->whereNull('kelas')->orWhereRaw("TRIM(kelas) = ''");
                })
                ->count();
        }

        return view('admin.student_group.index', compact(
            'groups',
            'summary',
            'unassignedStudentsCount',
            'unsyncedStudentsCount',
            'unsyncedClasses',
            'studentsMissingKelasCount'
        ));
    }

    /**
     * Printable F4 PDF view for student groups summary.
     */
    public function exportPdf()
    {
        $institution = Institution::where('user_id', (int) auth()->user()->getInstitutionId())->first();
        $data = $this->buildGroupReportData();

        return view('admin.student_group.export_pdf', array_merge($data, compact('institution')));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $institutionId = (int) auth()->user()->getInstitutionId();
        $normalizedName = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')));
        $request->merge(['name' => $normalizedName]);

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('student_groups', 'name')->where(function ($query) use ($institutionId) {
                    return $query->where('created_by', $institutionId);
                }),
            ],
        ]);

        if (StudentGroup::isPlaceholderName($normalizedName)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['name' => 'Nama kelompok tidak valid. Jangan gunakan tanda "-" atau teks kosong.']);
        }

        // Prevent case-insensitive duplicates within the same institution
        $caseDuplicate = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($normalizedName)])
            ->exists();

        if ($caseDuplicate) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['name' => 'Nama kelompok tersebut sudah ada di lembaga Anda.']);
        }

        $linkedCount = DB::transaction(function () use ($normalizedName, $institutionId) {
            $group = StudentGroup::withoutGlobalScope('created_by')->create([
                'name' => $normalizedName,
                'created_by' => $institutionId,
            ]);

            return $this->attachMatchingUnlinkedStudents($group, $institutionId);
        });

        $message = 'Kelompok peserta berhasil ditambahkan.';
        if ($linkedCount > 0) {
            $message .= " {$linkedCount} peserta dengan kelas yang sama otomatis ditautkan.";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, StudentGroup $studentGroup)
    {
        $institutionId = $this->authorizeGroupAccess($studentGroup);
        $normalizedName = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')));
        $request->merge(['name' => $normalizedName]);

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('student_groups', 'name')
                    ->where(function ($query) use ($institutionId) {
                        return $query->where('created_by', $institutionId);
                    })
                    ->ignore($studentGroup->id),
            ],
            'sync_student_kelas' => 'nullable|boolean',
        ]);

        if (StudentGroup::isPlaceholderName($normalizedName)) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui: nama kelompok tidak valid.');
        }

        $caseDuplicate = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->where('id', '!=', $studentGroup->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($normalizedName)])
            ->exists();

        if ($caseDuplicate) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui: nama kelompok sudah digunakan di lembaga Anda.');
        }

        $syncKelas = $request->boolean('sync_student_kelas', true);
        $syncedCount = 0;

        DB::transaction(function () use ($studentGroup, $normalizedName, $syncKelas, $institutionId, &$syncedCount) {
            $studentGroup->update(['name' => $normalizedName]);

            if ($syncKelas) {
                $syncedCount = Student::withoutGlobalScope('created_by')
                    ->where('created_by', $institutionId)
                    ->where('student_group_id', $studentGroup->id)
                    ->update(['kelas' => $normalizedName]);
            }
        });

        $message = 'Kelompok peserta berhasil diperbarui.';
        if ($syncedCount > 0) {
            $message .= " Kolom Kelas pada {$syncedCount} peserta ikut diselaraskan.";
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Sync student_groups from existing students' kelas column and vice versa.
     */
    public function syncFromStudents()
    {
        $institutionId = (int) auth()->user()->getInstitutionId();
        $result = StudentGroup::syncFromStudentsForInstitution($institutionId);

        if ($result['created_groups'] === 0 && $result['linked_students'] === 0 && $result['backfilled_kelas'] === 0 && $result['cleaned_placeholders'] === 0) {
            return redirect()->back()->with('info', 'Semua data kelas peserta sudah sinkron dengan kelompok.');
        }

        $msg = "Sinkronisasi selesai: {$result['created_groups']} kelompok baru dibuat, {$result['linked_students']} peserta ditautkan ke kelompok, {$result['backfilled_kelas']} kolom kelas peserta dilengkapi.";
        if ($result['cleaned_placeholders'] > 0) {
            $msg .= " {$result['cleaned_placeholders']} kelompok kosong/tanda '-' dibersihkan.";
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudentGroup $studentGroup)
    {
        $this->authorizeGroupAccess($studentGroup);

        if ($studentGroup->students()->count() > 0) {
            return redirect()->back()->with('error', 'Gagal hapus. Masih ada siswa di kelompok ini.');
        }

        $studentGroup->delete();

        return redirect()->back()->with('success', 'Kelompok peserta berhasil dihapus.');
    }
}
