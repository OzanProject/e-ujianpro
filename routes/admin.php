<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;

// Group Route untuk Admin Lembaga
Route::middleware(['auth', 'role:admin_lembaga,operator,pengajar'])->group(function () {

    // Route Dashboard Admin Lembaga
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Route Panduan Sistem
    Route::get('/guide', [\App\Http\Controllers\Admin\GuideController::class, 'index'])->name('admin.guide.index');

    // Route Resource Operator
    Route::get('operator/export-pdf', [\App\Http\Controllers\Admin\OperatorController::class, 'exportPdf'])->name('admin.operator.export_pdf');
    Route::post('operator/bulk-reset-password', [\App\Http\Controllers\Admin\OperatorController::class, 'bulkResetPassword'])->name('admin.operator.bulk_reset_password');
    Route::post('operator/bulk-destroy', [\App\Http\Controllers\Admin\OperatorController::class, 'bulkDestroy'])->name('admin.operator.bulk_destroy');
    Route::post('operator/{id}/reset-password', [\App\Http\Controllers\Admin\OperatorController::class, 'resetPassword'])->name('admin.operator.reset_password');
    Route::resource('operator', \App\Http\Controllers\Admin\OperatorController::class)->names('admin.operator');
    Route::prefix('exam_room')->name('admin.exam_room.')->group(function () {
        Route::get('fix_data', [\App\Http\Controllers\Admin\ExamRoomController::class, 'fixData'])->name('fix_data');
        Route::get('{id}/assignments', [\App\Http\Controllers\Admin\ExamRoomController::class, 'assignments'])->name('assignments');
        Route::post('{id}/assign_random', [\App\Http\Controllers\Admin\ExamRoomController::class, 'assignRandom'])->name('assign_random');
        Route::post('{id}/assign-balanced-gender', [\App\Http\Controllers\Admin\ExamRoomController::class, 'assignBalancedGender'])->name('assign_balanced_gender');
        Route::post('{id}/assign-balanced', [\App\Http\Controllers\Admin\ExamRoomController::class, 'assignBalancedGender'])->name('assign.balanced'); // Alias for compatibility
        Route::delete('{id}/bulk_remove', [\App\Http\Controllers\Admin\ExamRoomController::class, 'bulkRemove'])->name('bulk_remove');
        Route::delete('{id}/student/{student_id}', [\App\Http\Controllers\Admin\ExamRoomController::class, 'removeStudent'])->name('remove_student');
    });
    Route::resource('exam_room', \App\Http\Controllers\Admin\ExamRoomController::class)->names('admin.exam_room');

    // Route Resource Mata Pelajaran
    Route::get('subject/export-pdf', [\App\Http\Controllers\Admin\SubjectController::class, 'exportPdf'])->name('admin.subject.export_pdf');
    Route::post('subject/bulk-destroy', [\App\Http\Controllers\Admin\SubjectController::class, 'bulkDestroy'])->name('admin.subject.bulk_destroy');
    Route::resource('subject', \App\Http\Controllers\Admin\SubjectController::class)->names('admin.subject');

    // Route Resource Bank Soal
    Route::post('question/bulk-destroy', [\App\Http\Controllers\Admin\QuestionController::class, 'bulkDestroy'])->name('admin.question.bulk_destroy');
    Route::post('question/bulk-tag', [\App\Http\Controllers\Admin\QuestionController::class, 'bulkTag'])->name('admin.question.bulk_tag');
    Route::post('question/bulk-move-subject', [\App\Http\Controllers\Admin\QuestionController::class, 'bulkMoveSubject'])->name('admin.question.bulk_move_subject');
    Route::post('question/upload-image', [\App\Http\Controllers\Admin\QuestionController::class, 'uploadImage'])->name('admin.question.upload_image');
    Route::get('question/{question}/preview', [\App\Http\Controllers\Admin\QuestionController::class, 'preview'])->name('admin.question.preview');
    Route::post('question/import', [\App\Http\Controllers\Admin\QuestionController::class, 'import'])->name('admin.question.import');
    Route::get('question/template', [\App\Http\Controllers\Admin\QuestionController::class, 'downloadTemplate'])->name('admin.question.template');
    Route::get('question/template-word', [\App\Http\Controllers\Admin\QuestionController::class, 'downloadTemplateWord'])->name('admin.question.template.word');
    Route::get('question/export-word', [\App\Http\Controllers\Admin\QuestionController::class, 'exportWord'])->name('admin.question.export.word');
    Route::get('question/print-card', [\App\Http\Controllers\Admin\QuestionController::class, 'printCard'])->name('admin.question.print_card');
    Route::resource('question', \App\Http\Controllers\Admin\QuestionController::class)->names('admin.question');
    Route::post('reading_text/delete-all', [\App\Http\Controllers\Admin\ReadingTextController::class, 'deleteAll'])->name('admin.reading_text.delete_all');
    Route::resource('reading_text', \App\Http\Controllers\Admin\ReadingTextController::class)->names('admin.reading_text');
    Route::post('question_group/generate', [\App\Http\Controllers\Admin\QuestionGroupController::class, 'generate'])->name('admin.question_group.generate');
    Route::post('question_group/bulk-destroy', [\App\Http\Controllers\Admin\QuestionGroupController::class, 'bulkDestroy'])->name('admin.question_group.bulk_destroy');
    Route::resource('question_group', \App\Http\Controllers\Admin\QuestionGroupController::class)->names('admin.question_group');

    // Route Poin / Dompet
    Route::get('point', [\App\Http\Controllers\Admin\PointController::class, 'index'])->name('admin.point.index');
    Route::get('point/topup', [\App\Http\Controllers\Admin\PointController::class, 'topup'])->name('admin.point.topup');
    Route::get('point/checkout', [\App\Http\Controllers\Admin\PointController::class, 'checkout'])->name('admin.point.checkout');
    Route::post('point/checkout', [\App\Http\Controllers\Admin\PointController::class, 'storeCheckout'])->name('admin.point.checkout.store');
    Route::get('point/payment/{id}', [\App\Http\Controllers\Admin\PointController::class, 'payment'])->name('admin.point.payment');
    Route::post('point/payment/{id}', [\App\Http\Controllers\Admin\PointController::class, 'storePayment'])->name('admin.point.payment.store');

    // Route Resource Peserta (Siswa)
    Route::post('student/import', [\App\Http\Controllers\Admin\StudentController::class, 'import'])->name('admin.student.import');
    Route::get('student/template', [\App\Http\Controllers\Admin\StudentController::class, 'downloadTemplate'])->name('admin.student.template');
    Route::get('student/export', [\App\Http\Controllers\Admin\StudentController::class, 'export'])->name('admin.student.export');
    Route::get('student/export-pdf', [\App\Http\Controllers\Admin\StudentController::class, 'exportPdf'])->name('admin.student.export_pdf');
    Route::post('student/bulk-reset-password', [\App\Http\Controllers\Admin\StudentController::class, 'bulkResetPassword'])->name('admin.student.bulk_reset_password');
    Route::post('student/bulk-destroy', [\App\Http\Controllers\Admin\StudentController::class, 'bulkDestroy'])->name('admin.student.bulk_destroy');
    Route::post('student/delete-all', [\App\Http\Controllers\Admin\StudentController::class, 'deleteAll'])->name('admin.student.delete_all');
    Route::post('student/{id}/reset-password', [\App\Http\Controllers\Admin\StudentController::class, 'resetPassword'])->name('admin.student.reset_password');
    Route::get('student/cards', [\App\Http\Controllers\Admin\StudentController::class, 'printCards'])->name('admin.student.cards');
    Route::get('student/upload-photo', [\App\Http\Controllers\Admin\StudentController::class, 'uploadPhoto'])->name('admin.student.upload_photo');
    Route::post('student/upload-photo', [\App\Http\Controllers\Admin\StudentController::class, 'storePhoto'])->name('admin.student.store_photo');
    Route::post('student/upload-photo-ajax', [\App\Http\Controllers\Admin\StudentController::class, 'storePhotoAjax'])->name('admin.student.store_photo_ajax');
    Route::post('student/broadcast/email', [\App\Http\Controllers\Admin\StudentController::class, 'broadcastEmail'])->name('admin.student.broadcast.email');
    Route::post('student/broadcast/whatsapp', [\App\Http\Controllers\Admin\StudentController::class, 'broadcastWhatsapp'])->name('admin.student.broadcast.whatsapp');
    Route::resource('student', \App\Http\Controllers\Admin\StudentController::class)->names('admin.student');

    // Route Resource Jadwal Ujian
    Route::post('exam_session/{exam_session}/regenerate-token', [\App\Http\Controllers\Admin\ExamSessionController::class, 'regenerateToken'])->name('admin.exam_session.regenerate_token');
    Route::post('exam_session/bulk-regenerate-token', [\App\Http\Controllers\Admin\ExamSessionController::class, 'bulkRegenerateToken'])->name('admin.exam_session.bulk_regenerate_token');
    Route::get('exam_session/{exam_session}/proctors', [\App\Http\Controllers\Admin\ExamSessionController::class, 'assignProctors'])->name('admin.exam_session.proctors');
    Route::post('exam_session/{exam_session}/proctors', [\App\Http\Controllers\Admin\ExamSessionController::class, 'storeProctors'])->name('admin.exam_session.proctors.store');
    Route::post('exam_session/{exam_session}/duplicate', [\App\Http\Controllers\Admin\ExamSessionController::class, 'duplicate'])->name('admin.exam_session.duplicate');
    Route::resource('exam_session', \App\Http\Controllers\Admin\ExamSessionController::class)->names('admin.exam_session');

    // Route Monitoring (Full List for Admin)
    Route::get('monitoring', [\App\Http\Controllers\Admin\MonitoringController::class, 'index'])->name('admin.monitoring.index');

    // Route Resource Jenis Ujian (Master Data)
    Route::resource('exam_type', \App\Http\Controllers\Admin\ExamTypeController::class)->names('admin.exam_type');

    // Route Resource Paket Soal
    Route::resource('exam_package', \App\Http\Controllers\Admin\ExamPackageController::class)->names('admin.exam_package');
    Route::post('exam_package/{exam_package}/assign', [\App\Http\Controllers\Admin\ExamPackageController::class, 'assignQuestions'])->name('admin.exam_package.assign');
    Route::post('exam_package/{exam_package}/random', [\App\Http\Controllers\Admin\ExamPackageController::class, 'generateRandomQuestions'])->name('admin.exam_package.random');
    Route::post('exam_package/{exam_package}/sync-all', [\App\Http\Controllers\Admin\ExamPackageController::class, 'syncAll'])->name('admin.exam_package.sync_all');
    Route::get('exam_package/{exam_package}/preview', [\App\Http\Controllers\Admin\ExamPackageController::class, 'preview'])->name('admin.exam_package.preview');



    // Route Correction
    Route::get('correction', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'index'])->name('admin.correction.index');
    Route::get('correction/{session}', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'show'])->name('admin.correction.show');
    Route::get('correction/{attempt}/grade', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'edit'])->name('admin.correction.edit');
    Route::put('correction/{attempt}', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'update'])->name('admin.correction.update');
    Route::put('correction/{session}/kkm', [\App\Http\Controllers\Admin\ExamCorrectionController::class, 'updateKkm'])->name('admin.correction.update_kkm');

    // Institution Data
    Route::get('institution', [App\Http\Controllers\Admin\InstitutionController::class, 'index'])->name('admin.institution.index');
    Route::put('institution', [App\Http\Controllers\Admin\InstitutionController::class, 'update'])->name('admin.institution.update');
    Route::delete('institution/delete-asset/{type}', [App\Http\Controllers\Admin\InstitutionController::class, 'deleteAsset'])->name('admin.institution.delete_asset');

    // Score Scales (Konversi Skor)
    Route::resource('score-scales', App\Http\Controllers\Admin\ScoreScaleController::class)
        ->only(['index', 'store'])
        ->names('admin.score-scales');

    // Route Resource Teacher (Guru)
    Route::post('teacher/import', [\App\Http\Controllers\Admin\TeacherController::class, 'import'])->name('admin.teacher.import');
    Route::get('teacher/template', [\App\Http\Controllers\Admin\TeacherController::class, 'downloadTemplate'])->name('admin.teacher.template');
    Route::get('teacher/export-pdf', [\App\Http\Controllers\Admin\TeacherController::class, 'exportPdf'])->name('admin.teacher.export_pdf');
    Route::post('teacher/bulk-reset-password', [\App\Http\Controllers\Admin\TeacherController::class, 'bulkResetPassword'])->name('admin.teacher.bulk_reset_password');
    Route::post('teacher/bulk-destroy', [\App\Http\Controllers\Admin\TeacherController::class, 'bulkDestroy'])->name('admin.teacher.bulk_destroy');
    Route::post('teacher/{id}/approve', [\App\Http\Controllers\Admin\TeacherController::class, 'approve'])->name('admin.teacher.approve');
    Route::post('teacher/{id}/suspend', [\App\Http\Controllers\Admin\TeacherController::class, 'suspend'])->name('admin.teacher.suspend');
    Route::post('teacher/{id}/activate', [\App\Http\Controllers\Admin\TeacherController::class, 'activate'])->name('admin.teacher.activate');
    Route::post('teacher/{id}/reset-password', [\App\Http\Controllers\Admin\TeacherController::class, 'resetPassword'])->name('admin.teacher.reset_password');
    
    // Proctor Assignment for Teacher
    Route::get('teacher/{teacher}/assign-proctor', [\App\Http\Controllers\Admin\TeacherController::class, 'assignProctor'])->name('admin.teacher.assign_proctor');
    Route::post('teacher/{teacher}/store-proctor', [\App\Http\Controllers\Admin\TeacherController::class, 'storeProctor'])->name('admin.teacher.store_proctor');
    
    Route::resource('teacher', \App\Http\Controllers\Admin\TeacherController::class)->names('admin.teacher');

    // Route Student Group
    Route::get('student_group/export-pdf', [\App\Http\Controllers\Admin\StudentGroupController::class, 'exportPdf'])->name('admin.student_group.export_pdf');
    Route::post('student_group/sync-from-students', [\App\Http\Controllers\Admin\StudentGroupController::class, 'syncFromStudents'])->name('admin.student_group.sync');
    Route::resource('student_group', \App\Http\Controllers\Admin\StudentGroupController::class)->except(['create', 'edit', 'show'])->names('admin.student_group');

    // Route Learning Materials (Modul)
    Route::get('learning_material', [\App\Http\Controllers\Admin\LearningMaterialController::class, 'index'])->name('admin.learning_material.index');
    Route::post('learning_material', [\App\Http\Controllers\Admin\LearningMaterialController::class, 'store'])->name('admin.learning_material.store');
    Route::delete('learning_material/{learning_material}', [\App\Http\Controllers\Admin\LearningMaterialController::class, 'destroy'])->name('admin.learning_material.destroy');

    // Route Report
    Route::get('report', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('admin.report.index');
    Route::get('report/exam-schedule', [\App\Http\Controllers\Admin\ReportController::class, 'examSchedule'])->name('admin.report.exam_schedule');
    Route::get('report/exam-schedule/print', [\App\Http\Controllers\Admin\ReportController::class, 'printExamSchedule'])->name('admin.report.print_exam_schedule');
    Route::get('report/desk-card', [\App\Http\Controllers\Admin\ReportController::class, 'deskCardIndex'])->name('admin.report.desk_card.index');
    Route::get('report/desk-card/print', [\App\Http\Controllers\Admin\ReportController::class, 'printDeskCard'])->name('admin.report.desk_card.print');
    Route::get('report/attendance', [\App\Http\Controllers\Admin\ReportController::class, 'attendanceIndex'])->name('admin.report.attendance.index');
    Route::get('report/attendance/print', [\App\Http\Controllers\Admin\ReportController::class, 'printAttendance'])->name('admin.report.attendance.print');

    // Tambahan Laporan
    Route::get('report/student-room', [App\Http\Controllers\Admin\ReportController::class, 'studentRoomIndex'])->name('admin.report.student_room.index');
    Route::get('report/student-room/print', [App\Http\Controllers\Admin\ReportController::class, 'studentRoomPrint'])->name('admin.report.student_room.print');
    
    // Berita Acara
    Route::get('report/berita-acara', [App\Http\Controllers\Admin\ReportController::class, 'beritaAcaraIndex'])->name('admin.report.berita_acara.index');
    Route::get('report/berita-acara/print', [\App\Http\Controllers\Admin\ReportController::class, 'printBeritaAcara'])->name('admin.report.berita_acara.print');
    
    Route::get('report/tata-tertib-peserta', [\App\Http\Controllers\Admin\ReportController::class, 'tataTertibPeserta'])->name('admin.report.tata_tertib_peserta.print');
    Route::get('report/tata-tertib-pengawas', [\App\Http\Controllers\Admin\ReportController::class, 'tataTertibPengawas'])->name('admin.report.tata_tertib_pengawas.print');
    
    Route::get('report/denah-ruang', [\App\Http\Controllers\Admin\ReportController::class, 'denahRuangIndex'])->name('admin.report.denah_ruang.index');
    Route::get('report/denah-ruang/print', [\App\Http\Controllers\Admin\ReportController::class, 'printDenahRuang'])->name('admin.report.denah_ruang.print');
    
    // Buku Catatan Harian
    Route::get('report/daily-log', [\App\Http\Controllers\Admin\ReportController::class, 'dailyLogIndex'])->name('admin.report.daily_log.index');
    Route::get('report/daily-log/print', [\App\Http\Controllers\Admin\ReportController::class, 'printDailyLog'])->name('admin.report.daily_log.print');

    // Route Attendance Proctor (Dedicated)
    Route::get('report/attendance-proctor', [\App\Http\Controllers\Admin\ReportController::class, 'attendanceProctorIndex'])->name('admin.report.attendance_proctor.index');

    // Route Recap (Data Results)
    Route::get('recap/exam-result', [\App\Http\Controllers\Admin\RecapController::class, 'examResult'])->name('admin.recap.exam_result');
    Route::get('recap/print-exam-result', [\App\Http\Controllers\Admin\RecapController::class, 'printExamResult'])->name('admin.recap.print_exam_result');
    
    // Item Analysis
    Route::get('recap/item-analysis', [\App\Http\Controllers\Admin\RecapController::class, 'itemAnalysis'])->name('admin.recap.item_analysis');
    Route::get('recap/print-item-analysis', [\App\Http\Controllers\Admin\RecapController::class, 'printItemAnalysis'])->name('admin.recap.print_item_analysis');
    Route::get('recap/export-item-analysis', [\App\Http\Controllers\Admin\RecapController::class, 'exportItemAnalysis'])->name('admin.recap.export_item_analysis');
    Route::get('recap/attempt/{id}', [\App\Http\Controllers\Admin\RecapController::class, 'showAttempt'])->name('admin.recap.show_attempt');
    Route::delete('recap/exam-result/reset/{exam_session_id}', [\App\Http\Controllers\Admin\RecapController::class, 'resetExamResult'])->name('admin.recap.reset_exam_result');
    Route::delete('recap/exam-result/delete-attempt/{id}', [\App\Http\Controllers\Admin\RecapController::class, 'deleteExamAttempt'])->name('admin.recap.delete_exam_attempt');
    Route::post('recap/exam-result/recalculate/{exam_session_id}', [\App\Http\Controllers\Admin\RecapController::class, 'recalculateSessionScores'])->name('admin.recap.recalculate_scores');









    // Nanti akan kita tambahkan route untuk Operator, Lembaga, Materi, dll.
});




