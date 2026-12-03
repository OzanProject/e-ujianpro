<?php

namespace App\Imports;

use App\Models\Subject;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TeachersImport implements ToModel, WithHeadingRow
{
    protected int $institutionId;
    public $importedCount = 0;
    public $skippedCount = 0;
    public $duplicates = [];
    public $skippedErrors = [];

    public function __construct(?int $institutionId = null)
    {
        $this->institutionId = $institutionId ?? (int) auth()->user()->getInstitutionId();
    }

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $name = trim((string) ($row['nama_lengkap'] ?? $row['nama'] ?? ''));
        $email = mb_strtolower(trim((string) ($row['email'] ?? $row['username'] ?? '')));
        $passwordOpsional = trim((string) ($row['password_opsional'] ?? $row['password'] ?? ''));

        // Find subject and optional tag/tingkat columns dynamically
        $subjectsString = '';
        $tagsString = '';
        foreach ($row as $key => $val) {
            $keyStr = (string) $key;
            if ($subjectsString === '' && (str_contains($keyStr, 'mata_pelajaran') || str_contains($keyStr, 'subject') || str_contains($keyStr, 'mapel'))) {
                $subjectsString = trim((string) $val);
            } elseif ($tagsString === '' && (str_contains($keyStr, 'tag') || str_contains($keyStr, 'tingkat') || str_contains($keyStr, 'kelas'))) {
                $tagsString = trim((string) $val);
            }
        }

        if ($name === '' || $email === '') {
            return null;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->skippedCount++;
            $this->skippedErrors[] = "Baris untuk '{$name}': Format email '{$email}' tidak valid.";
            return null;
        }

        $passwordText = $passwordOpsional !== '' ? $passwordOpsional : '123456';
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $isExisting = (bool) $user;

        if ($user) {
            if ((int) $user->created_by !== $this->institutionId) {
                $this->skippedCount++;
                $this->skippedErrors[] = "Email '{$email}' sudah digunakan oleh lembaga lain.";
                return null;
            }

            if ($user->role !== 'pengajar') {
                $this->skippedCount++;
                $this->skippedErrors[] = "Email '{$email}' terdaftar dengan hak akses berbeda ({$user->role}).";
                return null;
            }

            $user->name = $name;
            if ($passwordOpsional !== '') {
                $user->password = Hash::make($passwordOpsional);
            }
            $user->save();

            $this->duplicates[] = "{$name} ({$email})";
        } else {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($passwordText),
                'role' => 'pengajar',
                'status' => 'active',
                'created_by' => $this->institutionId,
            ]);

            $this->importedCount++;
        }

        if ($subjectsString !== '') {
            $subjectNames = array_filter(array_map('trim', explode(',', $subjectsString)));
            $subjectIds = [];

            foreach ($subjectNames as $subjName) {
                $subject = $this->findOrCreateSubject($subjName);
                if ($subject) {
                    $subjectIds[] = $subject->id;
                }
            }

            if (!empty($subjectIds)) {
                if ($isExisting) {
                    $user->subjects()->syncWithoutDetaching($subjectIds);
                } else {
                    $user->subjects()->sync($subjectIds);
                }
            }
        }

        // Process optional teaching tags / levels (e.g. "Kelas 7, Kelas 9")
        if ($tagsString !== '' && Schema::hasTable('tags') && Schema::hasTable('tag_user')) {
            $tagNames = array_filter(array_map('trim', explode(',', $tagsString)));
            $tagIds = [];
            foreach ($tagNames as $tagName) {
                $cleanName = trim(preg_replace('/\s+/', ' ', $tagName));
                if ($cleanName === '') {
                    continue;
                }
                $tag = Tag::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])->first();
                if (!$tag) {
                    $tag = Tag::create(['name' => $cleanName]);
                }
                $tagIds[] = $tag->id;
            }

            if (!empty($tagIds)) {
                if ($isExisting) {
                    $user->tags()->syncWithoutDetaching($tagIds);
                } else {
                    $user->tags()->sync($tagIds);
                }
            }
        }

        return null; // Return null so ToModel doesn't double-save
    }

    /**
     * Look up subject by name or code within the institution; create it if not found.
     */
    protected function findOrCreateSubject(string $subjectNameOrCode): ?Subject
    {
        $term = trim(preg_replace('/\s+/', ' ', $subjectNameOrCode));
        if ($term === '') {
            return null;
        }

        $lowerTerm = mb_strtolower($term);

        $subject = Subject::withoutGlobalScope('created_by')
            ->where('created_by', $this->institutionId)
            ->where(function ($query) use ($lowerTerm) {
                $query->whereRaw('LOWER(code) = ?', [$lowerTerm])
                      ->orWhereRaw('LOWER(name) = ?', [$lowerTerm]);
            })
            ->first();

        if ($subject) {
            return $subject;
        }

        $cleanedName = preg_replace('/[^A-Za-z0-9]/', '', $term);
        $trailingDigits = '';
        if (preg_match('/(\d+)$/', $cleanedName, $digitMatches)) {
            $trailingDigits = $digitMatches[1];
            $prefixPart = substr($cleanedName, 0, -strlen($trailingDigits));
            $baseCode = strtoupper(substr($prefixPart, 0, max(1, 6 - strlen($trailingDigits))) . $trailingDigits);
        } else {
            $baseCode = strtoupper(substr($cleanedName, 0, 6));
        }
        if ($baseCode === '') {
            $baseCode = 'SUBJ';
        }

        $code = $baseCode;
        $counter = 1;
        while (Subject::withoutGlobalScope('created_by')->where('created_by', $this->institutionId)->where('code', $code)->exists()) {
            $suffix = (string) $counter;
            $code = strtoupper(substr($baseCode, 0, 10 - strlen($suffix)) . $suffix);
            $counter++;
        }

        return Subject::withoutGlobalScope('created_by')->create([
            'code' => $code,
            'name' => $term,
            'created_by' => $this->institutionId,
        ]);
    }
}
