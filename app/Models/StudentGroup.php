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
     * Normalize whitespace for display/storage.
     */
    public static function normalizeDisplayName(?string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $name));
    }

    /**
     * Canonical comparison key (ignores case, spaces, hyphens, underscores, dots)
     * so "VII-A" matches "VII A".
     */
    public static function normalizeComparisonKey(?string $name): string
    {
        return preg_replace('/[\s\-_.]+/', '', mb_strtolower(static::normalizeDisplayName($name)));
    }

    /**
     * Determine whether a class/group string is just a placeholder (e.g. "-", "--", "N/A").
     */
    public static function isPlaceholderName(?string $name): bool
    {
        $normalized = static::normalizeDisplayName($name);
        if ($normalized === '') {
            return true;
        }

        if (preg_match('/^[-–—_.\s]+$/', $normalized)) {
            return true;
        }

        return in_array(mb_strtolower($normalized), [
            '0',
            'null',
            'n/a',
            'na',
            'none',
            'tidak ada',
            'tanpa kelompok',
            'belum ada',
        ], true);
    }

    /**
     * Resolve existing group (exact case-insensitive first, then separator-insensitive)
     * for an institution or create a new one.
     */
    public static function resolveOrCreateForInstitution(string $name, int $institutionId): self
    {
        $normalized = static::normalizeDisplayName($name);
        $lowerName = mb_strtolower($normalized);
        $canonicalKey = static::normalizeComparisonKey($normalized);

        $groups = static::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->get();

        // 1. Exact case-insensitive match
        $exact = $groups->first(fn ($g) => mb_strtolower(static::normalizeDisplayName($g->name)) === $lowerName);
        if ($exact) {
            return $exact;
        }

        // 2. Separator-insensitive match (e.g. "VII A" matches existing "VII-A")
        if ($canonicalKey !== '') {
            $fuzzy = $groups->first(
                fn ($g) => !static::isPlaceholderName($g->name)
                    && static::normalizeComparisonKey($g->name) === $canonicalKey
            );
            if ($fuzzy) {
                return $fuzzy;
            }
        }

        return static::withoutGlobalScope('created_by')->create([
            'name' => $normalized,
            'created_by' => $institutionId,
        ]);
    }

    /**
     * Check whether any student or placeholder group in the institution needs synchronization.
     */
    public static function hasUnsyncedStudentsForInstitution(int $institutionId): bool
    {
        $groups = static::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->get(['id', 'name']);

        $placeholderGroupIds = $groups->filter(fn ($g) => static::isPlaceholderName($g->name))->pluck('id');
        if ($placeholderGroupIds->isNotEmpty()) {
            return true;
        }

        $validGroupIds = $groups->pluck('id');

        $students = Student::withoutGlobalScope('created_by')
            ->where('created_by', $institutionId)
            ->get(['id', 'student_group_id', 'kelas']);

        foreach ($students as $student) {
            $hasValidGroup = $student->student_group_id && $validGroupIds->contains($student->student_group_id);
            $hasValidKelas = !static::isPlaceholderName($student->kelas);

            if (!$hasValidGroup && $hasValidKelas) {
                return true;
            }

            if ($hasValidGroup && !$hasValidKelas) {
                return true;
            }
        }

        return false;
    }

    /**
     * Synchronize student_groups from existing students' kelas column, recover placeholder groups (e.g. "-"),
     * and backfill empty kelas from existing groups.
     */
    public static function syncFromStudentsForInstitution(int $institutionId): array
    {
        return DB::transaction(function () use ($institutionId) {
            $allGroups = static::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->get();

            $placeholderGroupIds = $allGroups
                ->filter(fn ($g) => static::isPlaceholderName($g->name))
                ->pluck('id')
                ->all();

            $validGroups = $allGroups->reject(fn ($g) => static::isPlaceholderName($g->name));
            $existingValidIds = $validGroups->pluck('id')->all();
            $groupsById = $validGroups->keyBy('id');

            $students = Student::withoutGlobalScope('created_by')
                ->where('created_by', $institutionId)
                ->get();

            $linkedCount = 0;
            $backfilledCount = 0;
            $createdGroupIds = [];
            $studentIdsByTargetGroup = [];
            $detachPlaceholderStudentIds = [];

            foreach ($students as $student) {
                $inPlaceholderGroup = $student->student_group_id && in_array($student->student_group_id, $placeholderGroupIds, true);
                $hasValidGroup = $student->student_group_id
                    && !$inPlaceholderGroup
                    && $groupsById->has($student->student_group_id);
                $hasValidKelas = !static::isPlaceholderName($student->kelas);

                if (!$hasValidGroup && $hasValidKelas) {
                    $group = static::resolveOrCreateForInstitution((string) $student->kelas, $institutionId);

                    if (!in_array($group->id, $existingValidIds, true)) {
                        $createdGroupIds[$group->id] = true;
                        $existingValidIds[] = $group->id;
                    }
                    $groupsById->put($group->id, $group);

                    $studentIdsByTargetGroup[$group->id][] = $student->id;
                } elseif ($inPlaceholderGroup && !$hasValidKelas) {
                    $detachPlaceholderStudentIds[] = $student->id;
                } elseif ($hasValidGroup && !$hasValidKelas) {
                    $group = $groupsById->get($student->student_group_id);
                    if ($group) {
                        $student->update(['kelas' => $group->name]);
                        $backfilledCount++;
                    }
                }
            }

            foreach ($studentIdsByTargetGroup as $groupId => $studentIds) {
                $group = $groupsById->get($groupId);
                $updated = Student::withoutGlobalScope('created_by')
                    ->whereIn('id', $studentIds)
                    ->update([
                        'student_group_id' => $groupId,
                        'kelas' => $group?->name,
                    ]);
                $linkedCount += $updated;
            }

            if (!empty($detachPlaceholderStudentIds)) {
                Student::withoutGlobalScope('created_by')
                    ->whereIn('id', $detachPlaceholderStudentIds)
                    ->update([
                        'student_group_id' => null,
                        'kelas' => null,
                    ]);
            }

            // Clean up empty placeholder groups (such as "-")
            $cleanedPlaceholders = 0;
            if (!empty($placeholderGroupIds)) {
                foreach ($placeholderGroupIds as $placeholderId) {
                    $remaining = Student::withoutGlobalScope('created_by')
                        ->where('student_group_id', $placeholderId)
                        ->count();
                    if ($remaining === 0) {
                        static::withoutGlobalScope('created_by')->where('id', $placeholderId)->delete();
                        $cleanedPlaceholders++;
                    }
                }
            }

            return [
                'created_groups' => count($createdGroupIds),
                'linked_students' => $linkedCount,
                'backfilled_kelas' => $backfilledCount,
                'cleaned_placeholders' => $cleanedPlaceholders,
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
            $name = static::normalizeDisplayName($group->name);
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

            $normalizedRest = preg_replace_callback('/\d+/', fn ($m) => str_pad($m[0], 5, '0', STR_PAD_LEFT), mb_strtolower($rest));

            return sprintf('%03d-%s-%s', $level, $normalizedRest, mb_strtolower($name));
        })->values();
    }
}
