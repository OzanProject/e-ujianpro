<?php

namespace Tests\Feature;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Question;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecapResetExamTest extends TestCase
{
    protected User $admin;
    protected User $otherAdmin;
    protected User $teacher;
    protected Institution $institution;
    protected Subject $subject;
    protected Subject $otherSubject;
    protected Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestingSchema();

        $this->admin = User::create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        $this->institution = Institution::create([
            'user_id' => $this->admin->id,
            'name' => 'SMP Test',
            'subdomain' => 'smptest',
        ]);

        $this->otherAdmin = User::create([
            'name' => 'Admin Lain',
            'email' => 'other@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->otherAdmin->id,
            'name' => 'SMP Lain',
            'subdomain' => 'smplain',
        ]);

        $this->teacher = User::create([
            'name' => 'Guru Bahasa',
            'email' => 'guru@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->subject = Subject::create([
            'code' => 'BIN',
            'name' => 'Bahasa Indonesia',
            'kkm' => 75,
            'created_by' => $this->admin->id,
        ]);

        $this->otherSubject = Subject::create([
            'code' => 'IPA',
            'name' => 'IPA Terpadu',
            'kkm' => 70,
            'created_by' => $this->admin->id,
        ]);

        $this->teacher->subjects()->attach($this->subject->id);

        $group = StudentGroup::create([
            'name' => 'VII-A',
            'created_by' => $this->admin->id,
        ]);

        $this->student = Student::create([
            'name' => 'Ani Siswa',
            'nis' => '20001',
            'password' => Hash::make('password'),
            'password_text' => 'password',
            'kelas' => 'VII-A',
            'student_group_id' => $group->id,
            'created_by' => $this->admin->id,
        ]);
    }

    private function createTestingSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('peserta_ujian');
            $table->string('status')->default('active');
            $table->integer('max_students')->nullable();
            $table->integer('points_balance')->default(0);
            $table->string('whatsapp')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('exam_room_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->string('subdomain')->unique();
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->integer('kkm')->default(75);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('subject_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::create('student_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('gender')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('nis');
            $table->string('nisn')->nullable();
            $table->string('password');
            $table->string('password_text')->nullable();
            $table->string('kelas')->nullable();
            $table->string('jurusan')->nullable();
            $table->string('participant_number')->nullable();
            $table->unsignedBigInteger('student_group_id')->nullable();
            $table->unsignedBigInteger('exam_room_id')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('question_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('score_scales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('institution_id');
            $table->unsignedBigInteger('question_group_id');
            $table->integer('correct_count');
            $table->decimal('scaled_score', 8, 2);
            $table->timestamps();
        });

        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('reading_text_id')->nullable();
            $table->unsignedBigInteger('question_group_id')->nullable();
            $table->longText('content');
            $table->string('type')->default('multiple_choice');
            $table->string('difficulty')->default('easy');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('question_id');
            $table->text('content');
            $table->text('match_content')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });

        Schema::create('exam_package_question', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_package_id');
            $table->unsignedBigInteger('question_id');
        });

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('exam_package_id')->nullable();
            $table->unsignedBigInteger('exam_type_id')->nullable();
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->integer('duration');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_score')->default(true);
            $table->string('token')->nullable();
            $table->string('target_kelas')->nullable();
            $table->integer('kkm')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_session_id');
            $table->unsignedBigInteger('student_id');
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->float('score')->default(0);
            $table->string('status')->default('in_progress');
            $table->integer('cheat_count')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_attempt_id');
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('question_option_id')->nullable();
            $table->text('answer_text')->nullable();
            $table->float('score')->default(0);
            $table->boolean('is_correct')->nullable();
            $table->boolean('is_doubtful')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    private function createExpiredSessionWithAttempt(?int $attemptCreatedBy = null, ?int $studentId = null, ?Subject $subject = null): array
    {
        $subject ??= $this->subject;
        $studentId ??= $this->student->id;

        $package = ExamPackage::create([
            'subject_id' => $subject->id,
            'name' => 'Paket Uji',
            'created_by' => $this->admin->id,
        ]);

        $question = Question::create([
            'subject_id' => $subject->id,
            'content' => 'Soal 1',
            'type' => 'essay',
            'created_by' => $this->admin->id,
        ]);

        $package->questions()->attach($question->id);

        $session = ExamSession::create([
            'title' => 'UTS Bahasa',
            'subject_id' => $subject->id,
            'exam_package_id' => $package->id,
            'start_time' => Carbon::now()->subHours(3),
            'end_time' => Carbon::now()->subHour(),
            'duration' => 60,
            'is_active' => false,
            'created_by' => $this->admin->id,
        ]);

        $attemptId = DB::table('exam_attempts')->insertGetId([
            'exam_session_id' => $session->id,
            'student_id' => $studentId,
            'start_time' => Carbon::now()->subHours(2),
            'end_time' => null,
            'score' => 80,
            'status' => 'completed',
            'cheat_count' => 0,
            'created_by' => $attemptCreatedBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('exam_answers')->insert([
            'exam_attempt_id' => $attemptId,
            'question_id' => $question->id,
            'answer_text' => 'Jawaban siswa',
            'score' => 80,
            'created_by' => $attemptCreatedBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$session, ExamAttempt::withoutGlobalScope('created_by')->findOrFail($attemptId)];
    }

    public function test_exam_result_page_renders_empty_and_selected_session_with_null_creator_and_deleted_student(): void
    {
        // Tanpa sesi terpilih -> 200 tanpa error
        $response = $this->actingAs($this->admin)->get(route('admin.recap.exam_result'));
        $response->assertStatus(200);
        $response->assertSee('Pilih Sesi Ujian');

        // Sesi dengan attempt created_by = null + attempt student terhapus
        [$session] = $this->createExpiredSessionWithAttempt(null, $this->student->id);
        DB::table('exam_attempts')->insert([
            'exam_session_id' => $session->id,
            'student_id' => 999999,
            'start_time' => Carbon::now()->subHour(),
            'end_time' => null,
            'score' => 50,
            'status' => 'in_progress',
            'cheat_count' => 0,
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $selectedResponse = $this->actingAs($this->admin)->get(route('admin.recap.exam_result', [
            'exam_session_id' => $session->id,
        ]));

        $selectedResponse->assertStatus(200);
        $selectedResponse->assertSee('Ani Siswa');
        $selectedResponse->assertSee('Siswa Terhapus');
        $selectedResponse->assertDontSee('cdn.datatables.net/plug-ins/1.10.25/i18n/Indonesian.json');
    }

    public function test_admin_can_delete_single_attempt_with_null_creator_and_reactivates_expired_session(): void
    {
        [$session, $attempt] = $this->createExpiredSessionWithAttempt(null);

        $response = $this->actingAs($this->admin)->delete(
            route('admin.recap.delete_exam_attempt', $attempt->id)
        );

        $response->assertRedirect(route('admin.recap.exam_result', ['exam_session_id' => $session->id]));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('exam_attempts', ['id' => $attempt->id]);
        $this->assertDatabaseMissing('exam_answers', ['exam_attempt_id' => $attempt->id]);

        $session->refresh();
        $this->assertTrue((bool) $session->is_active);
        $this->assertTrue($session->end_time->isFuture());
    }

    public function test_admin_can_reset_entire_session_including_null_creator_attempts_and_answers(): void
    {
        [$session, $attempt] = $this->createExpiredSessionWithAttempt(null);

        $secondAttemptId = DB::table('exam_attempts')->insertGetId([
            'exam_session_id' => $session->id,
            'student_id' => $this->student->id,
            'start_time' => Carbon::now()->subMinutes(50),
            'end_time' => Carbon::now()->subMinutes(10),
            'score' => 90,
            'status' => 'completed',
            'cheat_count' => 0,
            'created_by' => $this->otherAdmin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->delete(
            route('admin.recap.reset_exam_result', $session->id)
        );

        $response->assertRedirect(route('admin.recap.exam_result', ['exam_session_id' => $session->id]));
        $response->assertSessionHas('success');

        $this->assertEquals(0, DB::table('exam_attempts')->where('exam_session_id', $session->id)->count());
        $this->assertEquals(0, DB::table('exam_answers')->whereIn('exam_attempt_id', [$attempt->id, $secondAttemptId])->count());

        $session->refresh();
        $this->assertTrue((bool) $session->is_active);
        $this->assertTrue($session->end_time->isFuture());
    }

    public function test_other_institution_admin_cannot_reset_session_or_delete_attempt(): void
    {
        [$session, $attempt] = $this->createExpiredSessionWithAttempt(null);

        $resetResponse = $this->actingAs($this->otherAdmin)->delete(
            route('admin.recap.reset_exam_result', $session->id)
        );
        $resetResponse->assertStatus(403);

        $deleteResponse = $this->actingAs($this->otherAdmin)->delete(
            route('admin.recap.delete_exam_attempt', $attempt->id)
        );
        $deleteResponse->assertStatus(403);

        $this->assertDatabaseHas('exam_attempts', ['id' => $attempt->id]);
    }

    public function test_pengajar_can_reset_assigned_subject_session_but_blocked_from_unassigned_subject(): void
    {
        [$assignedSession, $assignedAttempt] = $this->createExpiredSessionWithAttempt(null, $this->student->id, $this->subject);
        [$unassignedSession, $unassignedAttempt] = $this->createExpiredSessionWithAttempt(null, $this->student->id, $this->otherSubject);

        $allowedResponse = $this->actingAs($this->teacher)->delete(
            route('pengajar.recap.reset_exam_result', $assignedSession->id)
        );
        $allowedResponse->assertRedirect(route('pengajar.recap.exam_result', ['exam_session_id' => $assignedSession->id]));
        $this->assertDatabaseMissing('exam_attempts', ['id' => $assignedAttempt->id]);

        $forbiddenResponse = $this->actingAs($this->teacher)->delete(
            route('pengajar.recap.reset_exam_result', $unassignedSession->id)
        );
        $forbiddenResponse->assertStatus(403);
        $this->assertDatabaseHas('exam_attempts', ['id' => $unassignedAttempt->id]);
    }
}
