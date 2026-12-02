<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\Subject;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    protected function getBaseRoute(): string
    {
        return auth()->user()->role === 'pengajar' ? 'pengajar.monitoring' : 'admin.monitoring';
    }

    protected function getAccessibleSubjects()
    {
        $user = auth()->user();

        if ($user->role === 'pengajar') {
            return $user->subjects()->orderBy('name')->get();
        }

        if ($user->role === 'super_admin') {
            return Subject::orderBy('name')->get();
        }

        return Subject::where('created_by', $user->getInstitutionId())
            ->orderBy('name')
            ->get();
    }

    public function index(Request $request)
    {
        $subjects = $this->getAccessibleSubjects();
        $subjectIds = $subjects->pluck('id');
        $now = now();

        $query = ExamSession::query()
            ->whereIn('subject_id', $subjectIds)
            ->with(['subject.creator.institution', 'examPackage'])
            ->withCount([
                'attempts',
                'attempts as active_attempts_count' => fn ($q) => $q->where('status', 'in_progress'),
                'attempts as completed_attempts_count' => fn ($q) => $q->where('status', 'completed'),
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('token', 'like', "%{$search}%")
                    ->orWhere('target_kelas', 'like', "%{$search}%")
                    ->orWhereHas('subject', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('target_kelas')) {
            $query->where('target_kelas', $request->target_kelas);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true)
                    ->where('start_time', '<=', $now)
                    ->where('end_time', '>=', $now);
            } elseif ($request->status === 'upcoming') {
                $query->where('is_active', true)
                    ->where('start_time', '>', $now);
            } elseif ($request->status === 'completed') {
                $query->where('is_active', true)
                    ->where('end_time', '<', $now);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $subjectNameSubquery = Subject::withoutGlobalScopes()
            ->select('name')
            ->whereColumn('subjects.id', 'exam_sessions.subject_id')
            ->limit(1);

        $sort = $request->get('sort', 'default');
        switch ($sort) {
            case 'subject_asc':
                $query->orderBy($subjectNameSubquery, 'asc')->orderBy('start_time', 'asc');
                break;
            case 'subject_desc':
                $query->orderBy($subjectNameSubquery, 'desc')->orderBy('start_time', 'asc');
                break;
            case 'latest':
                $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
                break;
            case 'start_asc':
                $query->orderBy('start_time', 'asc');
                break;
            case 'start_desc':
                $query->orderBy('start_time', 'desc');
                break;
            case 'default':
            default:
                $sort = 'default';
                $nowStr = $now->toDateTimeString();
                $query->orderByRaw(
                    'CASE
                        WHEN is_active = 1 AND start_time <= ? AND end_time >= ? THEN 1
                        WHEN is_active = 1 AND start_time > ? THEN 2
                        WHEN is_active = 1 AND end_time < ? THEN 3
                        ELSE 4
                    END ASC',
                    [$nowStr, $nowStr, $nowStr, $nowStr]
                )->orderBy('start_time', 'asc');
                break;
        }

        $perPage = in_array((int) $request->get('per_page', 10), [10, 20, 50, 100], true)
            ? (int) $request->get('per_page', 10)
            : 10;

        $sessions = $query->paginate($perPage)->withQueryString();
        $baseRoute = $this->getBaseRoute();

        return view('admin.monitoring.index', compact(
            'sessions',
            'baseRoute',
            'subjects',
            'sort',
            'perPage'
        ));
    }
}
