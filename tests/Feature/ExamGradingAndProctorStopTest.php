<?php

namespace Tests\Feature;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExamGradingAndProctorStopTest extends TestCase
{
    protected User $admin;
    protected User $proctor;
    protected Institution $institution;
    protected Subject $subject;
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
            'name' => 'SMA Test',
            'subdomain' => 'smatest',
        ]);

        $this->proctor = User::create([
            'name' => 'Proktor Ruang',
            'email' => 'proctor@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'proctor',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->subject = Subject::create([
            'code' => 'MAT',
            'name' => 'Matematika',
            'kkm' => 75,
            'created_by' => $this->admin->id,
        ]);

        $this->student = Student::create([
            'name' => 'Budi Siswa',
            'nis' => '10001',
            'password' => Hash::make('password'),
            'password_text' => 'password',
            'kelas' => 'X-A',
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

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->timestamps();
        });

        Schema::create('question_tag', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('tag_id');
        });

        Schema::create('reading_texts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('code')->nullable();
            $table->string('title')->nullable();
            $table->longText('content');
            $table->unsignedBigInteger('created_by')->nullable();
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

    private function createMixedSessionAndAttempt(): array
    {
        $package = ExamPackage::create([
            'subject_id' => $this->subject->id,
            'name' => 'Paket Campuran',
            'created_by' => $this->admin->id,
        ]);

        // 3 PG + 1 Essay = 4 total questions -> each PG worth 25 points
        $pgQuestions = [];
        $correctOptions = [];
        for ($i = 1; $i <= 3; $i++) {
            $q = Question::create([
                'subject_id' => $this->subject->id,
                'content' => "Soal PG {$i}",
                'type' => 'multiple_choice',
                'created_by' => $this->admin->id,
            ]);
            $optCorrect = QuestionOption::create([
                'question_id' => $q->id,
                'content' => 'Benar',
                'is_correct' => true,
            ]);
            QuestionOption::create([
                'question_id' => $q->id,
                'content' => 'Salah',
                'is_correct' => false,
            ]);

            $package->questions()->attach($q->id);
            $pgQuestions[] = $q;
            $correctOptions[] = $optCorrect;
        }

        $essayQuestion = Question::create([
            'subject_id' => $this->subject->id,
            'content' => 'Jelaskan konsep integral!',
            'type' => 'essay',
            'created_by' => $this->admin->id,
        ]);
        $package->questions()->attach($essayQuestion->id);

        $session = ExamSession::create([
            'title' => 'UTS Matematika',
            'subject_id' => $this->subject->id,
            'exam_package_id' => $package->id,
            'start_time' => now()->subMinutes(10),
            'end_time' => now()->addMinutes(50),
            'duration' => 60,
            'is_active' => true,
            'show_score' => true,
            'token' => 'ABCDE',
            'created_by' => $this->admin->id,
        ]);

        $attempt = ExamAttempt::create([
            'exam_session_id' => $session->id,
            'student_id' => $this->student->id,
            'start_time' => now()->subMinutes(5),
            'status' => 'in_progress',
            'created_by' => null, // Simulate legacy or student-created row without web auth
        ]);

        // Student answers 2 PG right, 1 PG wrong, 1 Essay answered
        $pgAns1 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $pgQuestions[0]->id,
            'question_option_id' => $correctOptions[0]->id,
            'is_correct' => true,
            'created_by' => null,
        ]);

        $pgAns2 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $pgQuestions[1]->id,
            'question_option_id' => $correctOptions[1]->id,
            'is_correct' => true,
            'created_by' => null,
        ]);

        $wrongOpt = QuestionOption::where('question_id', $pgQuestions[2]->id)->where('is_correct', false)->first();
        $pgAns3 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $pgQuestions[2]->id,
            'question_option_id' => $wrongOpt->id,
            'is_correct' => false,
            'created_by' => null,
        ]);

        $essayAns = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $essayQuestion->id,
            'answer_text' => 'Integral adalah anti-turunan.',
            'created_by' => null,
        ]);

        return compact('session', 'attempt', 'pgAns1', 'pgAns2', 'pgAns3', 'essayAns');
    }

    public function test_correction_update_preserves_pg_score_when_grading_essay_and_survives_recalculation(): void
    {
        ['session' => $session, 'attempt' => $attempt, 'pgAns1' => $pgAns1, 'pgAns2' => $pgAns2, 'essayAns' => $essayAns] =
            $this->createMixedSessionAndAttempt();

        // 1. Initial auto-grade (2/4 PG right = 50.00)
        $service = new ExamService();
        $initialScore = $service->gradeAttempt($attempt);
        $this->assertEquals(50.0, $initialScore);
        $this->assertEquals(25.0, $pgAns1->fresh()->score);
        $this->assertEquals(25.0, $pgAns2->fresh()->score);

        // 2. Teacher opens edit & submits Essay score = 20 (leaving PG untouched)
        $response = $this->actingAs($this->admin, 'web')
            ->put(route('admin.correction.update', $attempt->id), [
                'scores' => [
                    $essayAns->id => 20,
                ],
            ]);

        $response->assertRedirect(route('admin.correction.show', $session->id));
        $this->assertEquals(70.0, (float) $attempt->fresh()->score);
        $this->assertEquals(20.0, (float) $essayAns->fresh()->score);
        $this->assertTrue((bool) $essayAns->fresh()->is_correct);

        // 3. Recalculate session scores via RecapController -> must preserve Essay score (50 + 20 = 70)
        $recalcResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.recap.recalculate_scores', $session->id));

        $recalcResponse->assertRedirect(route('admin.recap.exam_result', ['exam_session_id' => $session->id]));
        $this->assertEquals(70.0, (float) $attempt->fresh()->score);
        $this->assertEquals(20.0, (float) $essayAns->fresh()->score);
    }

    public function test_proctor_stop_marks_completed_and_grades_attempt(): void
    {
        ['attempt' => $attempt, 'pgAns1' => $pgAns1] = $this->createMixedSessionAndAttempt();

        $response = $this->actingAs($this->proctor, 'web')
            ->postJson(route('proctor.monitor.stop', [
                'subdomain' => $this->institution->subdomain,
                'attempt' => $attempt->id,
            ]));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'score' => 50.0,
            ]);

        $freshAttempt = $attempt->fresh();
        $this->assertEquals('completed', $freshAttempt->status);
        $this->assertNotNull($freshAttempt->end_time);
        $this->assertEquals(50.0, (float) $freshAttempt->score);
        $this->assertEquals($this->admin->id, $freshAttempt->created_by);
        $this->assertEquals(25.0, (float) $pgAns1->fresh()->score);
    }

    public function test_student_exam_flow_sets_created_by_and_grades_on_finish(): void
    {
        ['session' => $session] = $this->createMixedSessionAndAttempt();
        // Clean existing attempt so student starts fresh
        ExamAttempt::query()->delete();
        ExamAnswer::query()->delete();

        $question = $session->examPackage->questions()->where('type', 'multiple_choice')->first();
        $correctOption = $question->options()->where('is_correct', true)->first();

        // Start exam as student
        $startResponse = $this->actingAs($this->student, 'student')
            ->post(route('student.exam.start', $session->id), [
                'token' => 'ABCDE',
            ]);
        $startResponse->assertRedirect(route('student.exam.show', $session->id));

        $attempt = ExamAttempt::where('exam_session_id', $session->id)
            ->where('student_id', $this->student->id)
            ->firstOrFail();

        $this->assertEquals($this->admin->id, $attempt->created_by);

        // Save 1 PG answer
        $storeResponse = $this->actingAs($this->student, 'student')
            ->postJson(route('student.exam.store_answer'), [
                'exam_session_id' => $session->id,
                'question_id' => $question->id,
                'option_id' => $correctOption->id,
                'type' => 'multiple_choice',
            ]);
        $storeResponse->assertOk()->assertJson(['status' => 'success']);

        $answer = ExamAnswer::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertEquals($this->admin->id, $answer->created_by);

        // Finish exam -> 1/4 correct = 25.00
        $finishResponse = $this->actingAs($this->student, 'student')
            ->post(route('student.exam.finish', $session->id));
        $finishResponse->assertRedirect(route('student.dashboard'));

        $this->assertEquals('completed', $attempt->fresh()->status);
        $this->assertEquals(25.0, (float) $attempt->fresh()->score);
    }

    public function test_correction_edit_page_renders_all_question_types_and_score_breakdown(): void
    {
        ['attempt' => $attempt, 'essayAns' => $essayAns] = $this->createMixedSessionAndAttempt();

        $gridQ = Question::create([
            'subject_id' => $this->subject->id,
            'content' => 'Soal Grid',
            'type' => 'boolean_grid',
            'created_by' => $this->admin->id,
        ]);
        $gridOpt = QuestionOption::create([
            'question_id' => $gridQ->id,
            'content' => 'Pernyataan 1',
            'is_correct' => true,
        ]);
        $attempt->examSession->examPackage->questions()->attach($gridQ->id);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $gridQ->id,
            'answer_text' => json_encode([$gridOpt->id => '1']),
            'created_by' => $this->admin->id,
        ]);

        // 3/5 objective right = 60.00 + 15 essay = 75.00
        $essayAns->update(['score' => 15, 'is_correct' => true]);
        (new ExamService())->gradeAttempt($attempt);

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.edit', $attempt->id));

        $response->assertOk()
            ->assertSee('Objektif: 60.00 (3/4 benar)')
            ->assertSee('Bobot maks soal ini: 20.00')
            ->assertSee('Maks Total Esai:')
            ->assertSee('15.00')
            ->assertSee('75.00')
            ->assertSee('Pernyataan 1')
            ->assertSee('Fokus Esai Saja (1)')
            ->assertSee('KKM: 75 (Default Mapel)')
            ->assertSee("essay_scores[{$essayAns->question_id}]");
    }

    public function test_correction_index_and_show_enforce_ownership_and_support_filters(): void
    {
        ['session' => $session, 'attempt' => $attempt] = $this->createMixedSessionAndAttempt();

        $otherAdmin = User::create([
            'name' => 'Admin Sekolah Lain',
            'email' => 'other@school.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        // Index renders session with attempt count (including created_by = null attempts) and clamps invalid limit
        $indexRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.index', ['limit' => 999999, 'search' => 'UTS']));
        $indexRes->assertOk()
            ->assertSee('UTS Matematika')
            ->assertSee('1 Peserta');

        // Show renders attempt with created_by = null and supports student search & status filter
        $showRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.show', [
                'session' => $session->id,
                'search' => 'Budi',
                'status' => 'in_progress',
                'limit' => 999999,
            ]));
        $showRes->assertOk()
            ->assertSee('Budi Siswa');

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.show', [
                'session' => $session->id,
                'status' => 'completed',
            ]))
            ->assertOk()
            ->assertDontSee('Budi Siswa');

        // Cross-tenant admin is denied access on show()
        $this->actingAs($otherAdmin, 'web')
            ->get(route('admin.correction.show', $session->id))
            ->assertForbidden();
    }

    public function test_correction_essay_filter_and_save_and_next_workflow(): void
    {
        ['session' => $session, 'attempt' => $attempt1, 'essayAns' => $essayAns1] = $this->createMixedSessionAndAttempt();

        $student2 = Student::create([
            'name' => 'Siti Siswa',
            'nis' => '10002',
            'password' => Hash::make('password'),
            'password_text' => 'password',
            'kelas' => 'X-A',
            'created_by' => $this->admin->id,
        ]);

        $attempt2 = ExamAttempt::create([
            'exam_session_id' => $session->id,
            'student_id' => $student2->id,
            'start_time' => now()->subMinutes(4),
            'status' => 'completed',
            'score' => 50,
            'created_by' => $this->admin->id,
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt2->id,
            'question_id' => $essayAns1->question_id,
            'answer_text' => 'Jawaban Siti',
            'score' => 0,
            'created_by' => $this->admin->id,
        ]);

        // Show page flags both attempts as Perlu Koreksi initially and shows essay_filter
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.show', ['session' => $session->id, 'essay_filter' => 'needs_grading']))
            ->assertOk()
            ->assertSee('Budi Siswa')
            ->assertSee('Siti Siswa')
            ->assertSee('Perlu Koreksi');

        // Edit page for attempt1 shows Peserta 1 / 2 and Save & Next button
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.edit', $attempt1->id))
            ->assertOk()
            ->assertSee('Peserta 1 / 2')
            ->assertSee('Fokus Esai Saja (1)')
            ->assertSee('Lanjut Peserta Berikutnya');

        // Submitting with essay_scores + next_action=next saves Budi's essay score and jumps straight to Siti's edit page
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.correction.update', $attempt1->id), [
                'essay_scores' => [$essayAns1->question_id => 25],
                'next_action' => 'next',
                'next_attempt_id' => $attempt2->id,
            ])
            ->assertRedirect(route('admin.correction.edit', $attempt2->id));

        $this->assertEquals(75.0, (float) $attempt1->fresh()->score);

        // Also verify grading an unanswered essay question (no prior ExamAnswer row) creates and grades it cleanly
        $essayAns2 = ExamAnswer::where('exam_attempt_id', $attempt2->id)->where('question_id', $essayAns1->question_id)->first();
        $essayAns2->delete();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.edit', $attempt2->id))
            ->assertOk()
            ->assertSee("essay_scores[{$essayAns1->question_id}]")
            ->assertSee('Belum Tuntas');

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.correction.update', $attempt2->id), [
                'essay_scores' => [$essayAns1->question_id => 30],
            ])
            ->assertRedirect(route('admin.correction.show', $session->id));

        $this->assertEquals(30.0, (float) $attempt2->fresh()->score);

        // Reset attempt2 essay back to 0 so graded/needs_grading filter assertions stay deterministic
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.correction.update', $attempt2->id), [
                'essay_scores' => [$essayAns1->question_id => 0],
            ]);
        session()->forget('success');

        // essay_filter=graded now shows only Budi, while needs_grading shows only Siti
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.show', ['session' => $session->id, 'essay_filter' => 'graded']))
            ->assertOk()
            ->assertViewHas('attempts', fn ($a) => $a->pluck('id')->all() === [$attempt1->id])
            ->assertSee('Budi Siswa')
            ->assertDontSee('Siti Siswa');

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.show', ['session' => $session->id, 'essay_filter' => 'needs_grading']))
            ->assertOk()
            ->assertViewHas('attempts', fn ($a) => $a->pluck('id')->all() === [$attempt2->id])
            ->assertSee('Siti Siswa')
            ->assertDontSee('Budi Siswa');

        // Quick update KKM from grade edit modal stays on grade page
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.correction.update_kkm', $session->id), [
                'kkm' => 70,
                'redirect_attempt_id' => $attempt1->id,
            ])
            ->assertRedirect(route('admin.correction.edit', $attempt1->id))
            ->assertSessionHas('success');

        $this->assertEquals(70, $session->fresh()->kkm);
        $this->assertEquals(70.0, $session->fresh()->getEffectiveKkm());
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.edit', $attempt1->id))
            ->assertOk()
            ->assertSee('KKM: 70 (Khusus Sesi)')
            ->assertSee('Tuntas');

        // Empty KKM resets session override back to subject default (75)
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.correction.update_kkm', $session->id), ['kkm' => null])
            ->assertRedirect(route('admin.correction.show', $session->id));

        $this->assertNull($session->fresh()->kkm);
        $this->assertEquals(75.0, $session->fresh()->getEffectiveKkm());
    }

    public function test_admin_can_create_update_preview_and_student_can_answer_matching_question(): void
    {
        // 1. Admin creates matching question
        $storeRes = $this->actingAs($this->admin, 'web')
            ->post(route('admin.question.store'), [
                'subject_id' => $this->subject->id,
                'content' => 'Jodohkan negara berikut dengan ibu kotanya!',
                'type' => 'matching',
                'difficulty' => 'medium',
                'options_matching' => [
                    ['left' => 'Indonesia', 'right' => 'Jakarta'],
                    ['left' => 'Jepang', 'right' => 'Tokyo'],
                    ['left' => 'Prancis', 'right' => 'Paris'],
                ],
            ]);

        $storeRes->assertRedirect(route('admin.question.index', ['subject_id' => $this->subject->id]));

        $question = Question::where('type', 'matching')->with('options')->firstOrFail();
        $this->assertCount(3, $question->options);
        $this->assertEquals('Jakarta', $question->options[0]->match_content);

        // 2. Admin can open index, create, edit, and preview pages cleanly
        $this->actingAs($this->admin, 'web')->get(route('admin.question.index'))
            ->assertOk()->assertSee('Menjodohkan');
        $this->actingAs($this->admin, 'web')->get(route('admin.question.create'))
            ->assertOk()->assertSee('Pasangan Menjodohkan');
        $this->actingAs($this->admin, 'web')->get(route('admin.question.edit', $question->id))
            ->assertOk()->assertSee('Jakarta');
        $this->actingAs($this->admin, 'web')->get(route('admin.question.preview', $question->id))
            ->assertOk()->assertSee('Indonesia')->assertSee('Jakarta');

        // 3. Student starts exam with matching question & answers all pairs correctly
        $package = ExamPackage::create([
            'subject_id' => $this->subject->id,
            'name' => 'Paket Menjodohkan',
            'created_by' => $this->admin->id,
        ]);
        $package->questions()->attach($question->id);

        $session = ExamSession::create([
            'title' => 'Ujian Menjodohkan',
            'subject_id' => $this->subject->id,
            'exam_package_id' => $package->id,
            'start_time' => now()->subMinutes(5),
            'end_time' => now()->addMinutes(55),
            'duration' => 60,
            'is_active' => true,
            'show_score' => true,
            'token' => 'MATCH',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->student, 'student')
            ->post(route('student.exam.start', $session->id), ['token' => 'MATCH'])
            ->assertRedirect(route('student.exam.show', $session->id));

        // Verify exam show renders matching dropdowns
        $this->actingAs($this->student, 'student')
            ->get(route('student.exam.show', $session->id))
            ->assertOk()
            ->assertSee('answer-matching')
            ->assertSee('Indonesia')
            ->assertSee('Jakarta');

        // Submit wrong match first -> score should be 0
        $wrongMapping = [
            $question->options[0]->id => $question->options[1]->id, // Indonesia -> Tokyo (wrong)
            $question->options[1]->id => $question->options[0]->id,
            $question->options[2]->id => $question->options[2]->id,
        ];

        $this->actingAs($this->student, 'student')
            ->postJson(route('student.exam.store_answer'), [
                'exam_session_id' => $session->id,
                'question_id' => $question->id,
                'type' => 'matching',
                'complex_answer' => $wrongMapping,
            ])->assertOk();

        $attempt = ExamAttempt::where('exam_session_id', $session->id)->firstOrFail();
        $this->assertEquals(0.0, (new ExamService())->gradeAttempt($attempt));

        // Submit all correct matches -> score should be 100
        $correctMapping = [
            $question->options[0]->id => $question->options[0]->id,
            $question->options[1]->id => $question->options[1]->id,
            $question->options[2]->id => $question->options[2]->id,
        ];

        $this->actingAs($this->student, 'student')
            ->postJson(route('student.exam.store_answer'), [
                'exam_session_id' => $session->id,
                'question_id' => $question->id,
                'type' => 'matching',
                'complex_answer' => $correctMapping,
            ])->assertOk();

        $this->actingAs($this->student, 'student')
            ->post(route('student.exam.finish', $session->id))
            ->assertRedirect(route('student.dashboard'));

        $this->assertEquals(100.0, (float) $attempt->fresh()->score);

        // 4. Verify correction edit, admin attempt detail, and student history render cleanly
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.correction.edit', $attempt->id))
            ->assertOk()->assertSee('Menjodohkan')->assertSee('Jakarta');

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.recap.show_attempt', $attempt->id))
            ->assertOk()->assertSee('Menjodohkan')->assertSee('Jakarta');

        $this->actingAs($this->student, 'student')
            ->get(route('student.history.show', $attempt->id))
            ->assertOk()->assertSee('Menjodohkan')->assertSee('Jakarta');
    }

    public function test_student_matching_distractors_and_cleared_answers_behave_cleanly(): void
    {
        $question = Question::create([
            'subject_id' => $this->subject->id,
            'content' => '<p>Jodohkan warna buah</p>',
            'type' => 'matching',
            'difficulty' => 'easy',
            'created_by' => $this->admin->id,
        ]);

        $optA = QuestionOption::create([
            'question_id' => $question->id,
            'content' => '<p>Apel</p>',
            'match_content' => '<p>Merah</p>',
            'is_correct' => true,
        ]);
        $optB = QuestionOption::create([
            'question_id' => $question->id,
            'content' => '<p>Pisang</p>',
            'match_content' => '<p>Kuning</p>',
            'is_correct' => true,
        ]);
        // Distractor option on the right column only
        QuestionOption::create([
            'question_id' => $question->id,
            'content' => '',
            'match_content' => '<p>Ungu Pengecoh</p>',
            'is_correct' => false,
        ]);

        $package = ExamPackage::create([
            'subject_id' => $this->subject->id,
            'name' => 'Paket Distractor',
            'created_by' => $this->admin->id,
        ]);
        $package->questions()->attach($question->id);

        $session = ExamSession::create([
            'title' => 'Ujian Distractor',
            'subject_id' => $this->subject->id,
            'exam_package_id' => $package->id,
            'start_time' => now()->subMinutes(5),
            'end_time' => now()->addMinutes(55),
            'duration' => 60,
            'is_active' => true,
            'show_score' => true,
            'token' => 'DIST1',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->student, 'student')
            ->post(route('student.exam.start', $session->id), ['token' => 'DIST1'])
            ->assertRedirect(route('student.exam.show', $session->id));

        // 1. Select an answer, then clear all dropdowns back to empty
        $this->actingAs($this->student, 'student')
            ->postJson(route('student.exam.store_answer'), [
                'exam_session_id' => $session->id,
                'question_id' => $question->id,
                'type' => 'matching',
                'complex_answer' => [$optA->id => $optA->id],
            ])->assertOk();

        $this->actingAs($this->student, 'student')
            ->postJson(route('student.exam.store_answer'), [
                'exam_session_id' => $session->id,
                'question_id' => $question->id,
                'type' => 'matching',
                'complex_answer' => [],
            ])->assertOk();

        $attempt = ExamAttempt::where('exam_session_id', $session->id)->firstOrFail();
        $saved = ExamAnswer::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertNull($saved->answer_text);
        $this->assertFalse($saved->hasSubstantiveAnswer('matching'));

        // Exam page reload should NOT mark nav-1 as answered and includes incomplete-submit blocker
        $examPage = $this->actingAs($this->student, 'student')
            ->get(route('student.exam.show', $session->id))
            ->assertOk();
        $examPage->assertDontSee('class="nav-item-btn answered" id="nav-1"', false);
        $examPage->assertSee('class="question-card notranslate" translate="no"', false);
        $examPage->assertSee('Soal Belum Selesai!');
        $examPage->assertSee('Jawaban belum dapat dikirim sebelum semua soal diisi.');
        // Right dropdown still shows distractor choice for student
        $examPage->assertSee('Ungu Pengecoh');

        // 2. Answer properly and finish -> history review should NOT render distractor as an empty premis row
        $this->actingAs($this->student, 'student')
            ->postJson(route('student.exam.store_answer'), [
                'exam_session_id' => $session->id,
                'question_id' => $question->id,
                'type' => 'matching',
                'complex_answer' => [
                    $optA->id => $optA->id,
                    $optB->id => $optB->id,
                ],
            ])->assertOk();

        $this->actingAs($this->student, 'student')
            ->post(route('student.exam.finish', $session->id))
            ->assertRedirect(route('student.dashboard'));

        $historyPage = $this->actingAs($this->student, 'student')
            ->get(route('student.history.show', $attempt->id))
            ->assertOk();
        $historyPage->assertSee('Merah')->assertSee('Kuning');
        $historyPage->assertDontSee('Ungu Pengecoh');
    }
}
