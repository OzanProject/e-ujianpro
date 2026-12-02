<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        $normalized = mb_strtolower(trim($group->name));

        $matchingIds = Student::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->whereNull('student_group_id')
            ->whereNotNull('kelas')
            ->whereRaw('LOWER(TRIM(kelas)) = ?', [$normalized])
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
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();
        $institutionId = (int) $user->getInstitutionId();

        $groupsQuery = StudentGroup::withCount('students');
        if ($user->role !== 'super_admin') {
            $groupsQuery->where('created_by', $institutionId);
        }

        $groups = StudentGroup::sortCollection($groupsQuery->get());

        $unsyncedQuery = Student::withoutGlobalScope('created_by')
            ->whereNull('student_group_id')
            ->whereNotNull('kelas')
            ->whereRaw("TRIM(kelas) != ''");

        if ($user->role !== 'super_admin') {
            $unsyncedQuery->where('created_by', $institutionId);
        }

        $unsyncedStudents = $unsyncedQuery->get(['id', 'kelas']);
        $unsyncedStudentsCount = $unsyncedStudents->count();
        $unsyncedClasses = $unsyncedStudents
            ->pluck('kelas')
            ->map(fn ($k) => trim(preg_replace('/\s+/', ' ', (string) $k)))
            ->filter()
            ->unique(fn ($k) => mb_strtolower($k))
            ->values();

        $missingKelasCountQuery = Student::withoutGlobalScope('created_by')
            ->whereNotNull('student_group_id')
            ->where(function ($q) {
                $q->whereNull('kelas')->orWhereRaw("TRIM(kelas) = ''");
            });

        if ($user->role !== 'super_admin') {
            $missingKelasCountQuery->where('created_by', $institutionId);
        }

        $studentsMissingKelasCount = $missingKelasCountQuery->count();

        return view('admin.student_group.index', compact(
            'groups',
            'unsyncedStudentsCount',
            'unsyncedClasses',
            'studentsMissingKelasCount'
        ));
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

        $result = DB::transaction(function () use ($institutionId) {
            $existingIds = StudentGroup::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->pluck('id')
                ->all();

            $unsyncedStudents = Student::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->whereNull('student_group_id')
                ->whereNotNull('kelas')
                ->whereRaw("TRIM(kelas) != ''")
                ->get();

            $linkedCount = 0;
            $createdGroupIds = [];

            foreach ($unsyncedStudents->groupBy(fn ($s) => mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $s->kelas)))) as $studentsInClass) {
                $displayClass = trim(preg_replace('/\s+/', ' ', (string) $studentsInClass->first()->kelas));
                $group = StudentGroup::resolveOrCreateForInstitution($displayClass, $institutionId);

                if (!in_array($group->id, $existingIds, true)) {
                    $createdGroupIds[$group->id] = true;
                }

                $updated = Student::withoutGlobalScope('created_by')
                    ->whereIn('id', $studentsInClass->pluck('id'))
                    ->update([
                        'student_group_id' => $group->id,
                        'kelas' => $group->name,
                    ]);

                $linkedCount += $updated;
            }

            // Backfill empty kelas column for students that already have a group
            $backfilledCount = 0;
            $missingKelasStudents = Student::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->whereNotNull('student_group_id')
                ->where(function ($q) {
                    $q->whereNull('kelas')->orWhereRaw("TRIM(kelas) = ''");
                })
                ->with(['group' => fn ($q) => $q->withoutGlobalScope('created_by')])
                ->get();

            foreach ($missingKelasStudents as $student) {
                if ($student->group) {
                    $student->update(['kelas' => $student->group->name]);
                    $backfilledCount++;
                }
            }

            return [
                'created_groups' => count($createdGroupIds),
                'linked_students' => $linkedCount,
                'backfilled_kelas' => $backfilledCount,
            ];
        });

        if ($result['created_groups'] === 0 && $result['linked_students'] === 0 && $result['backfilled_kelas'] === 0) {
            return redirect()->back()->with('info', 'Semua data kelas peserta sudah sinkron dengan kelompok.');
        }

        return redirect()->back()->with(
            'success',
            "Sinkronisasi selesai: {$result['created_groups']} kelompok baru dibuat, {$result['linked_students']} peserta ditautkan ke kelompok, {$result['backfilled_kelas']} kolom kelas peserta dilengkapi."
        );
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
