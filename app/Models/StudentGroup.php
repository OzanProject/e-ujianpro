<?php

namespace App\Models;

use App\Traits\Multitenantable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StudentGroup extends Model
{
    use HasFactory, Multitenantable;

    protected $fillable = ['name', 'created_by'];

    /**
     * Resolve existing group case-insensitively for an institution or create a new one.
     */
    public static function resolveOrCreateForInstitution(string $name, int $institutionId): self
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $name));

        $existing = static::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($normalized)])
            ->first();

        if ($existing) {
            return $existing;
        }

        return static::withoutGlobalScope('created_by')->create([
            'name' => $normalized,
            'created_by' => $institutionId,
        ]);
    }

    /**
     * Check whether any student in the institution has kelas/group mismatch that can be auto-synced.
     */
    public static function hasUnsyncedStudentsForInstitution(int $institutionId): bool
    {
        $validGroupIds = static::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->pluck('id');

        $hasUnlinkedClass = Student::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->whereNotNull('kelas')
            ->whereRaw("TRIM(kelas) != ''")
            ->where(function ($query) use ($validGroupIds) {
                $query->whereNull('student_group_id');
                if ($validGroupIds->isNotEmpty()) {
                    $query->orWhereNotIn('student_group_id', $validGroupIds);
                }
            })
            ->exists();

        if ($hasUnlinkedClass) {
            return true;
        }

        if ($validGroupIds->isEmpty()) {
            return false;
        }

        return Student::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->whereIn('student_group_id', $validGroupIds)
            ->where(function ($query) {
                $query->whereNull('kelas')->orWhereRaw("TRIM(kelas) = ''");
            })
            ->exists();
    }

    /**
     * Synchronize student_groups from existing students' kelas column and backfill empty kelas.
     */
    public static function syncFromStudentsForInstitution(int $institutionId): array
    {
        return DB::transaction(function () use ($institutionId) {
            $existingIds = static::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->pluck('id')
                ->all();

            $unsyncedStudents = Student::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->whereNotNull('kelas')
                ->whereRaw("TRIM(kelas) != ''")
                ->where(function ($query) use ($existingIds) {
                    $query->whereNull('student_group_id');
                    if (!empty($existingIds)) {
                        $query->orWhereNotIn('student_group_id', $existingIds);
                    }
                })
                ->get();

            $linkedCount = 0;
            $createdGroupIds = [];

            foreach ($unsyncedStudents->groupBy(fn ($s) => mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $s->kelas)))) as $studentsInClass) {
                $displayClass = trim(preg_replace('/\s+/', ' ', (string) $studentsInClass->first()->kelas));
                $group = static::resolveOrCreateForInstitution($displayClass, $institutionId);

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

            // Backfill empty kelas column for students that already belong to a group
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
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public static function sortCollection($groups)
    {
        $romans = [
            'TK' => 0, 'PAUD' => 0,
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
            'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12, 'XIII' => 13,
        ];

        return $groups->sortBy(function ($group) use ($romans) {
            $name = trim(preg_replace('/\s+/', ' ', (string) $group->name));
            $level = 999;
            $rest = $name;

            if (preg_match('/^(\d+)(?:[\s\-_.]*(.*))?$/', $name, $matches)) {
                $level = intval($matches[1]);
                $rest = trim((string) ($matches[2] ?? ''));
            } elseif (preg_match('/^(TK|PAUD|XIII|XII|XI|IX|VIII|VII|VI|IV|III|II|X|V|I)(?:$|[\s\-_.]+(.*))$/i', $name, $matches)) {
                $prefix = strtoupper($matches[1]);
                if (isset($romans[$prefix])) {
                    $level = $romans[$prefix];
                    $rest = trim((string) ($matches[2] ?? ''));
                }
            }

            // Pad numbers inside remaining label so e.g. 7-2 comes before 7-10, sorted A-Z
            $normalizedRest = preg_replace_callback('/\d+/', fn ($m) => str_pad($m[0], 5, '0', STR_PAD_LEFT), mb_strtolower($rest));

            return sprintf('%03d-%s-%s', $level, $normalizedRest, mb_strtolower($name));
        })->values();
    }
}
