<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;

class StudentsImport implements ToModel, WithHeadingRow
{
    protected $studentGroupId;
    protected $institutionId;
    protected $currentCount = 0;
    protected $maxStudents;
    public $skippedCount = 0;
    public $importedCount = 0;
    public $duplicates = [];

    public function __construct($studentGroupId = null)
    {
        $this->studentGroupId = $studentGroupId;
        $user = auth()->user();
        $this->institutionId = (int) $user->getInstitutionId();
        $this->maxStudents = $user->max_students;
        $this->currentCount = Student::withoutGlobalScope('created_by')
            ->where('created_by', $this->institutionId)
            ->count();
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Skip if Name or NIS is empty
        if (empty($row['nama_lengkap']) || empty($row['nis'])) {
            return null;
        }

        $nis = trim($row['nis']);
        $password_text = !empty($row['password_opsional']) ? $row['password_opsional'] : $nis;
        
        // 1. Find or Create User
        $user = User::where('email', $nis)->first();
        
        if (!$user) {
            $user = User::create([
                'name' => $row['nama_lengkap'],
                'email' => $nis, // Username = NIS
                'password' => Hash::make($password_text, ['rounds' => 4]), // Gunakan rounds=4 agar proses import lebih ringan & cepat
                'role' => 'peserta_ujian',
                'created_by' => auth()->id(),
            ]);
        }

        // 2. Find or Create Student linked to User
        $student = Student::where('nis', $nis)->first();

        if ($student) {
            // Found existing student - Track as Duplicate
            $this->duplicates[] = "{$row['nama_lengkap']} ($nis)";
        } else {
            // Check Quota (Local Counter) before creating Student Profile
            if (!is_null($this->maxStudents) && $this->currentCount >= $this->maxStudents) {
                 // Instead of Exception, we skip and count
                 $this->skippedCount++;
                 return null;
            }

            $student = new Student();
            $student->nis = $nis;
            $student->user_id = $user->id;
            $student->created_by = $this->institutionId; // Fix: assign institution owner
            
            // Increment local counter since we are adding a NEW student
            $this->currentCount++;
            $this->importedCount++;
        }

        // 3. Update Attributes (Always update for both New and Existing)
        $student->name = $row['nama_lengkap'];
        $student->gender = isset($row['jenis_kelamin_lp']) ? strtoupper(trim($row['jenis_kelamin_lp'])) : $student->gender;
        $student->nisn = isset($row['nisn_opsional']) ? trim($row['nisn_opsional']) : $student->nisn;
        $student->email = $user->email;
        $student->password = $user->password; // Keep synced
        $student->password_text = $student->password_text ?: $password_text; // Keep cleartext for cards
        $rawKelas = isset($row['kelas']) ? \App\Models\StudentGroup::normalizeDisplayName((string) $row['kelas']) : '';
        $student->kelas = !\App\Models\StudentGroup::isPlaceholderName($rawKelas) ? $rawKelas : $student->kelas;
        $student->jurusan = $row['jurusan'] ?? $student->jurusan;
        $student->participant_number = isset($row['no_peserta']) ? trim($row['no_peserta']) : $student->participant_number;
        
        // Fix: Claim orphaned data if created_by is missing
        if (is_null($student->created_by)) {
            // STRICT QUOTA CHECK FOR CLAIMING
            if (!is_null($this->maxStudents) && $this->currentCount >= $this->maxStudents) {
                // If existing but unclaimed, and quota full, we skip claiming modification but maybe we shouldn't fail the whole row?
                // Logic: If we can't claim, we probably shouldn't return it as "ours".
                $this->skippedCount++;
                return null; 
            }

            $student->created_by = $this->institutionId;
            $this->currentCount++; // Increment count because we just acquired a new student
        }

        $rawKelompok = isset($row['kelompok_opsional']) ? (string) $row['kelompok_opsional'] : '';
        $currentGroup = $student->student_group_id
            ? \App\Models\StudentGroup::withoutGlobalScope('created_by')->find($student->student_group_id)
            : null;
        $needsGroup = !$currentGroup || \App\Models\StudentGroup::isPlaceholderName($currentGroup->name);

        // Only update group if provided/selected, or auto-sync from kelas column (ignoring placeholders like "-")
        if ($this->studentGroupId) {
            $group = \App\Models\StudentGroup::withoutGlobalScope('created_by')
                ->where('created_by', $this->institutionId)
                ->find($this->studentGroupId);
            if ($group) {
                $student->student_group_id = $group->id;
                if (\App\Models\StudentGroup::isPlaceholderName($student->kelas)) {
                    $student->kelas = $group->name;
                }
            }
        } elseif (!\App\Models\StudentGroup::isPlaceholderName($rawKelompok)) {
            $group = \App\Models\StudentGroup::resolveOrCreateForInstitution(
                $rawKelompok,
                $this->institutionId
            );
            $student->student_group_id = $group->id;
            if (\App\Models\StudentGroup::isPlaceholderName($student->kelas)) {
                $student->kelas = $group->name;
            }
        } elseif (!\App\Models\StudentGroup::isPlaceholderName($student->kelas) && $needsGroup) {
            $group = \App\Models\StudentGroup::resolveOrCreateForInstitution(
                (string) $student->kelas,
                $this->institutionId
            );
            $student->student_group_id = $group->id;
            $student->kelas = $group->name;
        } elseif ($currentGroup && \App\Models\StudentGroup::isPlaceholderName($currentGroup->name)) {
            $student->student_group_id = null;
        }

        // Handle Exam Room
        if (!empty($row['ruangan_opsional'])) {
            $roomName = trim($row['ruangan_opsional']);
            $room = \App\Models\ExamRoom::withoutGlobalScope('created_by')
                        ->where('name', $roomName)
                        ->where('created_by', $this->institutionId)
                        ->first();
            if ($room) {
                $student->exam_room_id = $room->id;
            }
        }

        return $student;
    }

    // Map headings to simplify access (optional, depending on Excel format)
    // The WithHeadingRow concern automatically slugifies headings: "Nama Lengkap" -> "nama_lengkap"
}
