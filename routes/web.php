<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;


// 1. Route Default / Halaman Utama
Route::get('/', function () {
    // Tampilan Landing Page untuk Aplikasi E-Ujian
    return view('welcome');
});

// 2. Route Dashboard Utama (dari Laravel Breeze, kita kostumisasi untuk Pengarahan Peran)
Route::get('/dashboard', function () {
    $user = auth()->user();

    // Lakukan pengarahan (redirect) berdasarkan peran
    if ($user) {
        if ($user->role === 'super_admin') {
            return redirect()->route('admin.super.dashboard');
        } elseif ($user->role === 'admin_lembaga') {
            return redirect()->route('admin.dashboard');
        } elseif ($user->role === 'pengajar') {
            return redirect()->route('pengajar.dashboard');
        } elseif ($user->role === 'peserta_ujian') {
            return redirect()->route('peserta.dashboard');
        } elseif ($user->role === 'operator') {
            return redirect()->route('admin.dashboard');
        } elseif ($user->role === 'proctor') {
            // Fetch Institution Subdomain
            $adminId = $user->created_by;
            // Assuming Admin has Institution. 
            // We can query Institution directly by user_id
            $institution = \App\Models\Institution::where('user_id', $adminId)->first();
            $subdomain = $institution ? $institution->subdomain : 'default'; // Fallback if orphaned

            return redirect()->route('proctor.dashboard', ['subdomain' => $subdomain]);
        }
    }

    // Jika tidak ada peran spesifik (atau jika Breeze default dashboard digunakan)
    return view('dashboard');

})->middleware(['auth', 'verified'])->name('dashboard');

// 3. Route Profile (DIPERTAHANKAN dari Laravel Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


// 4. Import Route Otentikasi dan Admin

// Memuat route otentikasi (login, register, dll) dari Laravel Breeze
Route::get('/page/{slug}', [App\Http\Controllers\PageController::class, 'show'])->name('page.show');

require __DIR__ . '/auth.php';

// Route Super Admin
Route::prefix('admin/super')->name('admin.super.')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\SuperAdminController::class, 'dashboard'])->name('dashboard');
    // Manage Institutions
    Route::get('/institutions', [App\Http\Controllers\Admin\SuperAdminController::class, 'institutions'])->name('institutions.index');
    Route::get('/institutions/create', [App\Http\Controllers\Admin\SuperAdminController::class, 'create'])->name('institutions.create');
    Route::post('/institutions', [App\Http\Controllers\Admin\SuperAdminController::class, 'store'])->name('institutions.store');
    Route::post('/institutions/{id}/quota', [App\Http\Controllers\Admin\SuperAdminController::class, 'updateQuota'])->name('institutions.update_quota');
    Route::post('/institutions/{id}/approve', [App\Http\Controllers\Admin\SuperAdminController::class, 'approve'])->name('institutions.approve');
    Route::post('/institutions/{id}/suspend', [App\Http\Controllers\Admin\SuperAdminController::class, 'suspend'])->name('institutions.suspend');
    Route::post('/institutions/{id}/activate', [App\Http\Controllers\Admin\SuperAdminController::class, 'activate'])->name('institutions.activate');
    Route::delete('/institutions/{id}', [App\Http\Controllers\Admin\SuperAdminController::class, 'destroy'])->name('institutions.destroy');

    // Points Verification
    Route::get('/points', [App\Http\Controllers\Admin\SuperAdminPointController::class, 'index'])->name('points.index');
    Route::post('/points/{id}/approve', [App\Http\Controllers\Admin\SuperAdminPointController::class, 'approve'])->name('points.approve');
    Route::post('/points/{id}/reject', [App\Http\Controllers\Admin\SuperAdminPointController::class, 'reject'])->name('points.reject');

    // Platform Settings
    Route::get('/settings', [App\Http\Controllers\Admin\SuperAdminSettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [App\Http\Controllers\Admin\SuperAdminSettingController::class, 'update'])->name('settings.update');

    // System Announcements
    Route::resource('announcements', App\Http\Controllers\Admin\SuperAdminAnnouncementController::class)->except(['create', 'edit', 'show']);
    Route::post('announcements/{id}/toggle', [App\Http\Controllers\Admin\SuperAdminAnnouncementController::class, 'toggleStatus'])->name('announcements.toggle');
});

// Memuat route untuk Panel Admin (Admin Lembaga dan Pengajar) dan Peserta
// Kita akan menggunakan prefix 'admin' untuk memuat routes/admin.php
// meskipun di dalamnya ada route untuk pengajar dan peserta
Route::prefix('admin')->group(function () {
    require __DIR__ . '/admin.php';
});

// 5. Route for Student Area
Route::prefix('siswa')->name('student.')->group(function () {
    // Guest Routes
    Route::middleware('guest:student')->group(function () {
        Route::get('login', [App\Http\Controllers\Student\AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [App\Http\Controllers\Student\AuthController::class, 'login']);
    });

    // Authenticated Routes
    Route::middleware('auth:student')->group(function () {
        Route::post('logout', [App\Http\Controllers\Student\AuthController::class, 'logout'])->name('logout');
        Route::get('dashboard', [App\Http\Controllers\Student\DashboardController::class, 'index'])->name('dashboard');

        // Exam Routes
        Route::get('exam/{id}/confirmation', [App\Http\Controllers\Student\ExamController::class, 'confirmation'])->name('exam.confirmation');
        Route::post('exam/{id}/start', [App\Http\Controllers\Student\ExamController::class, 'start'])->name('exam.start');
        Route::get('exam/{id}/start', [App\Http\Controllers\Student\ExamController::class, 'confirmation']); // Fallback for refresh
        Route::get('exam/{id}/show', [App\Http\Controllers\Student\ExamController::class, 'show'])->name('exam.show');
        Route::post('exam/store-answer', [App\Http\Controllers\Student\ExamController::class, 'storeAnswer'])->name('exam.store_answer');
        Route::post('exam/report-cheat', [App\Http\Controllers\Student\ExamController::class, 'reportCheat'])->name('exam.report_cheat');
        Route::post('exam/{id}/finish', [App\Http\Controllers\Student\ExamController::class, 'finish'])->name('exam.finish');

        // History Routes
        Route::get('history', [App\Http\Controllers\Student\HistoryController::class, 'index'])->name('history.index');
        Route::get('history/{exam_session}', [App\Http\Controllers\Student\HistoryController::class, 'show'])->name('history.show');
    });
});

// 5a. Route for Student Area (Subdomain / Institution Specific)
// Matches: http://127.0.0.1:8000/smpn4kdp/siswa/dashboard
Route::prefix('{subdomain}/siswa')->name('institution.student.')->middleware(['tenant'])->group(function () {
    // Guest Routes
    Route::middleware('guest:student')->group(function () {
        Route::get('login', [App\Http\Controllers\Student\AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [App\Http\Controllers\Student\AuthController::class, 'login']);
    });

    // Authenticated Routes
    Route::middleware('auth:student')->group(function () {
        Route::post('logout', [App\Http\Controllers\Student\AuthController::class, 'logout'])->name('logout');
        Route::get('dashboard', [App\Http\Controllers\Student\DashboardController::class, 'index'])->name('dashboard');

        // Exam Routes
        Route::get('exam/{id}/confirmation', [App\Http\Controllers\Student\ExamController::class, 'confirmation'])->name('exam.confirmation');
        Route::post('exam/{id}/start', [App\Http\Controllers\Student\ExamController::class, 'start'])->name('exam.start');
        Route::get('exam/{id}/start', [App\Http\Controllers\Student\ExamController::class, 'confirmation']); // Fallback for refresh
        Route::get('exam/{id}/show', [App\Http\Controllers\Student\ExamController::class, 'show'])->name('exam.show');
        Route::post('exam/store-answer', [App\Http\Controllers\Student\ExamController::class, 'storeAnswer'])->name('exam.store_answer');
        Route::post('exam/report-cheat', [App\Http\Controllers\Student\ExamController::class, 'reportCheat'])->name('exam.report_cheat');
        Route::post('exam/{id}/finish', [App\Http\Controllers\Student\ExamController::class, 'finish'])->name('exam.finish');

        // History Routes
        Route::get('history', [App\Http\Controllers\Student\HistoryController::class, 'index'])->name('history.index');
        Route::get('history/{exam_session}', [App\Http\Controllers\Student\HistoryController::class, 'show'])->name('history.show');
    });
});

// Portal / Choice Route
Route::get('/portal', function () {
    return view('portal');
})->name('portal');

// Institution Specific Routes (White Label)
Route::group(['prefix' => '{subdomain}', 'middleware' => ['tenant']], function () {
    // Admin/Staff Login
    Route::get('/login', [App\Http\Controllers\InstitutionLandingController::class, 'login'])->name('institution.login');
    Route::post('/login', [App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store']); // Handle POST same as generic

    // Landing Page (Must be last in this group or handled carefully)
    Route::get('/', [App\Http\Controllers\InstitutionLandingController::class, 'index'])->name('institution.landing');
});

Route::group(['prefix' => '{subdomain}/proctor', 'middleware' => ['auth', 'role:proctor,admin_lembaga,pengajar,operator,super_admin', 'tenant'], 'as' => 'proctor.'], function () {
    Route::get('/dashboard', [\App\Http\Controllers\Proctor\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/monitor/{session}', [\App\Http\Controllers\Proctor\MonitorController::class, 'show'])->name('monitor.show');
    Route::get('/monitor/{session}/data', [\App\Http\Controllers\Proctor\MonitorController::class, 'getData'])->name('monitor.data');
    Route::post('/monitor/reset/{attempt}', [\App\Http\Controllers\Proctor\MonitorController::class, 'reset'])->name('monitor.reset');
    Route::post('/monitor/stop/{attempt}', [\App\Http\Controllers\Proctor\MonitorController::class, 'stop'])->name('monitor.stop');
});

// Route Group untuk Pengajar (Guru)
Route::middleware(['auth', 'role:pengajar'])->prefix('pengajar')->name('pengajar.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    
    // Bank Soal Khusus Pengajar
    Route::post('question/bulk-destroy', [\App\Http\Controllers\Admin\QuestionController::class, 'bulkDestroy'])->name('question.bulk_destroy');
    Route::post('question/bulk-tag', [\App\Http\Controllers\Admin\QuestionController::class, 'bulkTag'])->name('question.bulk_tag');
    Route::post('question/bulk-move-subject', [\App\Http\Controllers\Admin\QuestionController::class, 'bulkMoveSubject'])->name('question.bulk_move_subject');
    Route::post('question/upload-image', [\App\Http\Controllers\Admin\QuestionController::class, 'uploadImage'])->name('question.upload_image');
    Route::get('question/{question}/preview', [\App\Http\Controllers\Admin\QuestionController::class, 'preview'])->name('question.preview');
    Route::post('question/import', [\App\Http\Controllers\Admin\QuestionController::class, 'import'])->name('question.import');
    Route::get('question/template', [\App\Http\Controllers\Admin\QuestionController::class, 'downloadTemplate'])->name('question.template');
    Route::get('question/template-word', [\App\Http\Controllers\Admin\QuestionController::class, 'downloadTemplateWord'])->name('question.template.word');
    Route::get('question/export-word', [\App\Http\Controllers\Admin\QuestionController::class, 'exportWord'])->name('question.export.word');
    Route::get('question/print-card', [\App\Http\Controllers\Admin\QuestionController::class, 'printCard'])->name('question.print_card');
    Route::resource('question', \App\Http\Controllers\Admin\QuestionController::class);

    // Additional Teaching Resources
    Route::post('question_group/generate', [\App\Http\Controllers\Admin\QuestionGroupController::class, 'generate'])->name('question_group.generate');
    Route::post('question_group/bulk-destroy', [\App\Http\Controllers\Admin\QuestionGroupController::class, 'bulkDestroy'])->name('question_group.bulk_destroy');
    Route::resource('question_group', \App\Http\Controllers\Admin\QuestionGroupController::class);
    Route::resource('reading_text', \App\Http\Controllers\Admin\ReadingTextController::class);
    Route::resource('learning_material', \App\Http\Controllers\Admin\LearningMaterialController::class);
    Route::resource('exam_package', \App\Http\Controllers\Admin\ExamPackageController::class);
    Route::post('exam_package/{exam_package}/assign', [\App\Http\Controllers\Admin\ExamPackageController::class, 'assignQuestions'])->name('exam_package.assign');
    Route::post('exam_package/{exam_package}/random', [\App\Http\Controllers\Admin\ExamPackageController::class, 'generateRandomQuestions'])->name('exam_package.random');
    Route::post('exam_package/{exam_package}/sync-all', [\App\Http\Controllers\Admin\ExamPackageController::class, 'syncAll'])->name('exam_package.sync_all');
    Route::get('exam_package/{exam_package}/preview', [\App\Http\Controllers\Admin\ExamPackageController::class, 'preview'])->name('exam_package.preview');

    // Exam Sessions & Monitoring
    Route::post('exam_session/{exam_session}/duplicate', [\App\Http\Controllers\Admin\ExamSessionController::class, 'duplicate'])->name('exam_session.duplicate');
    Route::resource('exam_session', \App\Http\Controllers\Admin\ExamSessionController::class);
    Route::post('exam_session/{exam_session}/regenerate-token', [\App\Http\Controllers\Admin\ExamSessionController::class, 'regenerateToken'])->name('exam_session.regenerate_token');
    Route::post('exam_session/bulk-regenerate-token', [\App\Http\Controllers\Admin\ExamSessionController::class, 'bulkRegenerateToken'])->name('exam_session.bulk_regenerate_token');
    Route::get('monitoring', [\App\Http\Controllers\Admin\MonitoringController::class, 'index'])->name('monitoring.index');

    // Corrections & Scoring
    Route::get('correction', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'index'])->name('correction.index');
    Route::get('correction/{session}', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'show'])->name('correction.show');
    Route::get('correction/{attempt}/grade', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'edit'])->name('correction.edit');
    Route::put('correction/{attempt}', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'update'])->name('correction.update');
    Route::put('correction/{session}/kkm', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'updateKkm'])->name('correction.update_kkm');

    // Reports & Analytics
    Route::get('report', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('report.index');
    Route::get('report/exam-schedule', [\App\Http\Controllers\Admin\ReportController::class, 'examSchedule'])->name('report.exam_schedule');
    Route::get('report/exam-schedule/print', [\App\Http\Controllers\Admin\ReportController::class, 'printExamSchedule'])->name('report.print_exam_schedule');
    Route::get('report/attendance', [\App\Http\Controllers\Admin\ReportController::class, 'attendanceIndex'])->name('report.attendance.index');
    Route::get('report/attendance/print', [\App\Http\Controllers\Admin\ReportController::class, 'printAttendance'])->name('report.attendance.print');
    Route::get('report/student-room', [\App\Http\Controllers\Admin\ReportController::class, 'studentRoomIndex'])->name('report.student_room.index');
    Route::get('report/student-room/print', [\App\Http\Controllers\Admin\ReportController::class, 'studentRoomPrint'])->name('report.student_room.print');
    Route::get('report/attendance-proctor', [\App\Http\Controllers\Admin\ReportController::class, 'attendanceProctorIndex'])->name('report.attendance_proctor.index');

    // Tambahan Laporan Administrasi Ujian
    Route::get('report/berita-acara', [\App\Http\Controllers\Admin\ReportController::class, 'beritaAcaraIndex'])->name('report.berita_acara.index');
    Route::get('report/berita-acara/print', [\App\Http\Controllers\Admin\ReportController::class, 'printBeritaAcara'])->name('report.berita_acara.print');
    
    Route::get('report/tata-tertib-peserta', [\App\Http\Controllers\Admin\ReportController::class, 'tataTertibPeserta'])->name('report.tata_tertib_peserta.print');
    Route::get('report/tata-tertib-pengawas', [\App\Http\Controllers\Admin\ReportController::class, 'tataTertibPengawas'])->name('report.tata_tertib_pengawas.print');
    
    Route::get('report/denah-ruang', [\App\Http\Controllers\Admin\ReportController::class, 'denahRuangIndex'])->name('report.denah_ruang.index');
    Route::get('report/denah-ruang/print', [\App\Http\Controllers\Admin\ReportController::class, 'printDenahRuang'])->name('report.denah_ruang.print');
    
    // Buku Catatan Harian
    Route::get('report/daily-log', [\App\Http\Controllers\Admin\ReportController::class, 'dailyLogIndex'])->name('report.daily_log.index');
    Route::get('report/daily-log/print', [\App\Http\Controllers\Admin\ReportController::class, 'printDailyLog'])->name('report.daily_log.print');
    
    // Recap results
    Route::get('recap/exam-result', [\App\Http\Controllers\Admin\RecapController::class, 'examResult'])->name('recap.exam_result');
    Route::get('recap/exam-result/print', [\App\Http\Controllers\Admin\RecapController::class, 'printExamResult'])->name('recap.print_exam_result');
    Route::get('recap/item-analysis', [\App\Http\Controllers\Admin\RecapController::class, 'itemAnalysis'])->name('recap.item_analysis');
    Route::get('recap/item-analysis/print', [\App\Http\Controllers\Admin\RecapController::class, 'printItemAnalysis'])->name('recap.print_item_analysis');
    Route::get('recap/item-analysis/export', [\App\Http\Controllers\Admin\RecapController::class, 'exportItemAnalysis'])->name('recap.export_item_analysis');
    Route::get('recap/attempt/{id}', [\App\Http\Controllers\Admin\RecapController::class, 'showAttempt'])->name('recap.show_attempt');
    Route::delete('recap/exam-result/reset/{exam_session_id}', [\App\Http\Controllers\Admin\RecapController::class, 'resetExamResult'])->name('recap.reset_exam_result');
    Route::delete('recap/exam-result/delete-attempt/{id}', [\App\Http\Controllers\Admin\RecapController::class, 'deleteExamAttempt'])->name('recap.delete_exam_attempt');
    Route::post('recap/exam-result/recalculate/{exam_session_id}', [\App\Http\Controllers\Admin\RecapController::class, 'recalculateSessionScores'])->name('recap.recalculate_scores');
});
