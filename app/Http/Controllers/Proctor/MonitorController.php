<?php

namespace App\Http\Controllers\Proctor;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Student;
use App\Services\ExamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitorController extends Controller
{
    protected function authorizeSessionAccess(ExamSession $session): void
    {
        $proctor = auth()->user();

        if ($proctor->role === 'super_admin') {
            return;
        }

        $institutionId = (int) $proctor->getInstitutionId();
        $ownerId = (int) ($session->subject?->created_by ?? $session->created_by);

        if ($ownerId !== $institutionId) {
            abort(403, 'Akses Ditolak.');
        }

        if ($proctor->role === 'pengajar') {
            $teachesSubject = $proctor->subjects()->where('subjects.id', $session->subject_id)->exists();
            $assignedProctor = DB::table('exam_session_proctors')
                ->where('exam_session_id', $session->id)
                ->where('user_id', $proctor->id)
                ->exists();

            if (!$teachesSubject && !$assignedProctor) {
                abort(403, 'Akses Ditolak.');
            }
        }
    }

    protected function getAssignedRoomIds(int $sessionId, $proctor): array
    {
        return DB::table('exam_session_proctors')
            ->where('exam_session_id', $sessionId)
            ->where('user_id', $proctor->id)
            ->pluck('exam_room_id')
            ->toArray();
    }

    protected function resolveInstitutionOwnerId(ExamSession $session, $user): int
    {
        if ($user->role === 'super_admin') {
            return (int) ($session->subject?->created_by ?? $session->created_by);
        }

        return (int) $user->getInstitutionId();
    }

    public function show($subdomain, $id)
    {
        $session = ExamSession::with(['subject', 'examPackage'])->findOrFail($id);
        $this->authorizeSessionAccess($session);
        $proctor = auth()->user();

        $query = ExamAttempt::where('exam_session_id', $id)
            ->with('student.examRoom');

        $assignedRooms = $this->getAssignedRoomIds((int) $id, $proctor);

        if (count($assignedRooms) > 0) {
            $query->whereHas('student', function ($q) use ($assignedRooms) {
                $q->whereIn('exam_room_id', $assignedRooms);
            });
        } elseif ($proctor->exam_room_id) {
            $query->whereHas('student', function ($q) use ($proctor) {
                $q->where('exam_room_id', $proctor->exam_room_id);
            });
        }

        $attempts = $query->orderBy('updated_at', 'desc')->get();

        return view('proctor.monitor', compact('session', 'attempts'));
    }

    public function getData($subdomain, $id)
    {
        $session = ExamSession::with('subject')->findOrFail($id);
        $this->authorizeSessionAccess($session);
        $proctor = auth()->user();

        $adminId = $this->resolveInstitutionOwnerId($session, $proctor);

        $studentsQuery = Student::with('examRoom')->where(function ($q) use ($adminId) {
            $q->where('created_by', $adminId)
                ->orWhereHas('user', function ($uq) use ($adminId) {
                    $uq->where('created_by', $adminId);
                });
        });

        $assignedRooms = $this->getAssignedRoomIds((int) $id, $proctor);

        if (count($assignedRooms) > 0) {
            $studentsQuery->whereIn('exam_room_id', $assignedRooms);
        } elseif ($proctor->exam_room_id) {
            $studentsQuery->where('exam_room_id', $proctor->exam_room_id);
        }

        $allStudents = $studentsQuery->get();

        // Filter valid students based on target_kelas (matching Student Dashboard logic).
        $romans = [
            'TK' => 0, 'PAUD' => 0,
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
            'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12, 'XIII' => 13,
        ];

        $validStudents = $allStudents->filter(function ($student) use ($session, $romans) {
            if (!$session->target_kelas) {
                return true;
            }

            $parts = explode(' ', str_replace('-', ' ', (string) $student->kelas));
            $first = strtoupper($parts[0] ?? '');
            $studentLevel = null;

            if (isset($romans[$first])) {
                $studentLevel = (string) $romans[$first];
            } elseif (is_numeric($first)) {
                $studentLevel = (string) intval($first);
            }

            return (string) $studentLevel === (string) $session->target_kelas;
        });

        $attempts = ExamAttempt::where('exam_session_id', $id)
            ->whereIn('student_id', $validStudents->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $data = $validStudents->map(function ($student) use ($attempts) {
            $attempt = $attempts->get($student->id);
            $studentNumber = $student->nis ?: ($student->nisn ?: '-');
            $roomName = $student->examRoom?->name ?? '-';
            $kelas = $student->kelas ?? '-';

            if ($attempt) {
                $numericScore = is_numeric($attempt->score) ? (float) $attempt->score : null;

                return [
                    'id' => $attempt->id,
                    'student_name' => $student->name ?? 'Unknown',
                    'student_number' => $studentNumber,
                    'kelas' => $kelas,
                    'room_name' => $roomName,
                    'start_time' => $attempt->start_time ? $attempt->start_time->format('H:i:s') : '-',
                    'status' => $attempt->status,
                    'score' => $numericScore !== null ? number_format($numericScore, 2) : ($attempt->score ?? '-'),
                    'score_num' => $numericScore,
                    'last_activity' => $attempt->updated_at ? $attempt->updated_at->diffForHumans() : '-',
                    'is_online' => $attempt->updated_at ? $attempt->updated_at->diffInMinutes(now()) < 5 : false,
                    'cheat_count' => (int) ($attempt->cheat_count ?? 0),
                    'updated_at_ts' => $attempt->updated_at ? $attempt->updated_at->timestamp : 0,
                ];
            }

            return [
                'id' => 'student_' . $student->id,
                'student_name' => $student->name ?? 'Unknown',
                'student_number' => $studentNumber,
                'kelas' => $kelas,
                'room_name' => $roomName,
                'start_time' => '-',
                'status' => 'Belum Mulai',
                'score' => '-',
                'score_num' => null,
                'last_activity' => '-',
                'is_online' => false,
                'cheat_count' => 0,
                'updated_at_ts' => 0,
            ];
        })->values();

        return response()->json($data);
    }

    public function reset($subdomain, $id)
    {
        $attempt = ExamAttempt::withoutGlobalScope('created_by')
            ->with('examSession.subject')
            ->findOrFail($id);

        if ($attempt->examSession) {
            $this->authorizeSessionAccess($attempt->examSession);
        } else {
            $proctor = auth()->user();
            if ($proctor->role !== 'super_admin' && (int) $attempt->created_by !== (int) $proctor->getInstitutionId()) {
                abort(403, 'Akses Ditolak.');
            }
        }

        // Reset only the individual student's attempt without silently extending global session end_time.
        $attempt->status = 'in_progress';
        $attempt->start_time = now();
        $attempt->end_time = null;
        $attempt->cheat_count = 0;
        $attempt->save();

        $session = $attempt->examSession;
        $sessionClosed = $session && (!$session->is_active || ($session->end_time && $session->end_time <= now()));

        $message = $sessionClosed
            ? 'Login & waktu siswa berhasil di-reset. Catatan: jadwal sesi saat ini non-aktif atau telah berakhir, perpanjang jadwal di menu Jadwal Ujian bila siswa perlu masuk kembali.'
            : 'Login & waktu siswa berhasil di-reset. Siswa dapat melanjutkan ujian.';

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function stop($subdomain, $id)
    {
        $proctor = auth()->user();
        $institutionId = $proctor->getInstitutionId();

        $attempt = ExamAttempt::withoutGlobalScope('created_by')
            ->with('examSession.subject')
            ->findOrFail($id);

        if ($attempt->examSession) {
            $this->authorizeSessionAccess($attempt->examSession);
        } elseif ((int) $attempt->created_by !== (int) $institutionId && $proctor->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $attempt->status = 'completed';
        $attempt->end_time = $attempt->end_time ?? now();
        if (!$attempt->created_by && $institutionId) {
            $attempt->created_by = $institutionId;
        }
        $attempt->save();

        $examService = new ExamService();
        $finalScore = $examService->gradeAttempt($attempt);

        return response()->json([
            'success' => true,
            'message' => 'Ujian siswa berhasil dihentikan. Nilai akhir: ' . number_format($finalScore, 2),
            'score' => $finalScore,
        ]);
    }
}
