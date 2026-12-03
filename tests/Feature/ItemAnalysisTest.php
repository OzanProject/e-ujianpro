<?php

namespace Tests\Feature;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ReadingText;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\Subject;
use App\Models\User;
use App\Services\ItemAnalysisService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ItemAnalysisTest extends TestCase
{
    protected User $admin;
    protected User $otherAdmin;
    protected User $teacher;
    protected Institution $institution;
    protected Subject $subject;
    protected Subject $otherSubject;
    protected StudentGroup $groupA;
    protected StudentGroup $groupB;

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
            'name' => 'Guru Matematika',
            'email' => 'guru@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->subject = Subject::create([
            'code' => 'MTK',
            'name' => 'Matematika',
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

        $this->groupA = StudentGroup::create([
            'name' => 'VII-A',
            'created_by' => $this->admin->id,
        ]);

        $this->groupB = StudentGroup::create([
            'name' => 'VII-B',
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
            $table->string('address')->nullable();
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
            $table->string('nis');
            $table->string('password');
            $table->string('password_text')->nullable();
            $table->string('kelas')->nullable();
            $table->unsignedBigInteger('student_group_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('question_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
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

    private function createAnalyzableSession(): array
    {
        $readingText = ReadingText::create([
            'subject_id' => $this->subject->id,
            'title' => 'Teks Stimulus',
            'content' => '<p>Bacalah data berikut.</p>',
            'created_by' => $this->admin->id,
        ]);

        // Q1: Ideal PG question (upper 4 get it right, lower 4 get it wrong => P=0.50, D=1.00)
        $q1 = Question::create([
            'subject_id' => $this->subject->id,
            'reading_text_id' => $readingText->id,
            'content' => '<p>Hasil 2 + 2 adalah...</p>',
            'type' => 'multiple_choice',
            'created_by' => $this->admin->id,
        ]);
        $q1OptA = QuestionOption::create(['question_id' => $q1->id, 'content' => '4', 'is_correct' => true]);
        $q1OptB = QuestionOption::create(['question_id' => $q1->id, 'content' => '5', 'is_correct' => false]);
        $q1OptC = QuestionOption::create(['question_id' => $q1->id, 'content' => '6', 'is_correct' => false]);

        // Q2: Inverted PG question (upper misses, lower gets right => P=0.50, D=-1.00 => Ditolak)
        $q2 = Question::create([
            'subject_id' => $this->subject->id,
            'content' => '<p>Soal bermasalah / kunci terbalik</p>',
            'type' => 'multiple_choice',
            'created_by' => $this->admin->id,
        ]);
        $q2OptA = QuestionOption::create(['question_id' => $q2->id, 'content' => 'Kunci Keliru', 'is_correct' => true]);
        $q2OptB = QuestionOption::create(['question_id' => $q2->id, 'content' => 'Jawaban Sebenarnya', 'is_correct' => false]);

        // Q3: Matching question
        $q3 = Question::create([
            'subject_id' => $this->subject->id,
            'content' => '<p>Pasangkan bangun datar</p>',
            'type' => 'matching',
            'created_by' => $this->admin->id,
        ]);
        $q3Opt1 = QuestionOption::create([
            'question_id' => $q3->id,
            'content' => 'Segitiga',
            'match_content' => '3 sisi',
            'is_correct' => true,
        ]);
        QuestionOption::create([
            'question_id' => $q3->id,
            'content' => '',
            'match_content' => '5 sisi',
            'is_correct' => false,
        ]);

        // Q4: Essay question
        $q4 = Question::create([
            'subject_id' => $this->subject->id,
            'content' => '<p>Jelaskan teorema Pythagoras</p>',
            'type' => 'essay',
            'created_by' => $this->admin->id,
        ]);

        $package = ExamPackage::create([
            'subject_id' => $this->subject->id,
            'name' => 'Paket Analisis',
            'created_by' => $this->admin->id,
        ]);
        $package->questions()->attach([$q1->id, $q2->id, $q3->id, $q4->id]);

        $session = ExamSession::create([
            'title' => 'PTS Matematika',
            'subject_id' => $this->subject->id,
            'exam_package_id' => $package->id,
            'start_time' => Carbon::now()->subHours(2),
            'end_time' => Carbon::now()->addHours(2),
            'duration' => 90,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        // 8 completed students (Kelley 27% = 2 upper, 2 lower) + 1 in_progress + 1 deleted student completed
        for ($i = 1; $i <= 8; $i++) {
            $isUpperHalf = $i <= 4;
            $student = Student::create([
                'name' => 'Siswa ' . $i,
                'nis' => '3000' . $i,
                'password' => Hash::make('password'),
                'kelas' => $isUpperHalf ? 'VII-A' : 'VII-B',
                'student_group_id' => $isUpperHalf ? $this->groupA->id : $this->groupB->id,
                'created_by' => $this->admin->id,
            ]);

            $attempt = ExamAttempt::create([
                'exam_session_id' => $session->id,
                'student_id' => $student->id,
                'start_time' => Carbon::now()->subMinutes(60),
                'end_time' => Carbon::now()->subMinutes(10),
                'score' => $isUpperHalf ? (90 - $i) : (50 - $i),
                'status' => 'completed',
                'created_by' => null, // test multitenancy bypass
            ]);

            // Q1: upper half right, lower half chooses B (C is never chosen -> passive distractor)
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'question_id' => $q1->id,
                'question_option_id' => $isUpperHalf ? $q1OptA->id : $q1OptB->id,
                'is_correct' => $isUpperHalf,
                'created_by' => null,
            ]);

            // Q2: inverted -> upper misses (chooses B), lower hits (chooses A)
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'question_id' => $q2->id,
                'question_option_id' => $isUpperHalf ? $q2OptB->id : $q2OptA->id,
                'is_correct' => !$isUpperHalf,
                'created_by' => null,
            ]);

            // Q3: upper matches correctly, lower wrong
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'question_id' => $q3->id,
                'answer_text' => json_encode([$q3Opt1->id => $isUpperHalf ? $q3Opt1->id : 999999]),
                'is_correct' => false, // intentionally stale to confirm ItemAnalysisService re-evaluates via ExamService
                'created_by' => null,
            ]);

            // Q4 Essay (weight 25): upper scores 22, lower scores 10
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'question_id' => $q4->id,
                'answer_text' => 'a^2 + b^2 = c^2',
                'score' => $isUpperHalf ? 22 : 10,
                'created_by' => null,
            ]);
        }

        // Add 1 in_progress attempt that must be excluded from metrics
        $inProgressStudent = Student::create([
            'name' => 'Belum Selesai',
            'nis' => '39999',
            'password' => Hash::make('password'),
            'kelas' => 'VII-A',
            'student_group_id' => $this->groupA->id,
            'created_by' => $this->admin->id,
        ]);
        ExamAttempt::create([
            'exam_session_id' => $session->id,
            'student_id' => $inProgressStudent->id,
            'start_time' => Carbon::now()->subMinutes(5),
            'score' => 0,
            'status' => 'in_progress',
            'created_by' => null,
        ]);

        return [$session, $q1, $q2, $q3, $q4];
    }

    public function test_item_analysis_service_computes_ctt_metrics_distractors_and_excludes_in_progress(): void
    {
        [$session] = $this->createAnalyzableSession();

        $service = new ItemAnalysisService();
        $analysis = $service->analyzeSession($session, 75.0);

        $this->assertEquals(8, $analysis['completedCount']);
        $this->assertEquals(1, $analysis['inProgressCount']);
        $this->assertEquals(2, $analysis['upperLowerGroupSize']); // round(8 * 0.27) = 2

        // Q1: 4/8 right => P=0.50, upper=2/2 lower=0/2 => D=1.00, C never picked => Pasif
        $q1Metric = $analysis['itemMetrics'][0];
        $this->assertEquals(0.50, $q1Metric['difficulty_index']);
        $this->assertEquals('Sedang', $q1Metric['difficulty_label']);
        $this->assertEquals(1.00, $q1Metric['discrimination_index']);
        $this->assertEquals('Sangat Baik', $q1Metric['discrimination_label']);
        $this->assertEquals('Ada Pengecoh Pasif', $q1Metric['distractor_status']);
        $this->assertEquals('accepted', $q1Metric['recommendation_code']);

        // Q2: inverted => P=0.50, D=-1.00 => reject
        $q2Metric = $analysis['itemMetrics'][1];
        $this->assertEquals(-1.00, $q2Metric['discrimination_index']);
        $this->assertEquals('Negatif (Terbalik)', $q2Metric['discrimination_label']);
        $this->assertEquals('reject', $q2Metric['recommendation_code']);

        // Q3: matching re-evaluated despite stale DB is_correct=false
        $q3Metric = $analysis['itemMetrics'][2];
        $this->assertEquals(4, $q3Metric['correct_count']);
        $this->assertEquals(0.50, $q3Metric['difficulty_index']);
        $this->assertEquals(1.00, $q3Metric['discrimination_index']);

        // Q4: essay average = (4*22 + 4*10)/8 = 16 / 25 => P=0.64, D=(22-10)/25=0.48
        $q4Metric = $analysis['itemMetrics'][3];
        $this->assertEquals(16.0, $q4Metric['essay_avg_score']);
        $this->assertEquals(25.0, $q4Metric['essay_max_score']);
        $this->assertEquals(0.64, $q4Metric['difficulty_index']);
        $this->assertEquals(0.48, $q4Metric['discrimination_index']);
    }

    public function test_item_analysis_page_print_and_excel_export_work_with_group_filter_and_deleted_student(): void
    {
        [$session] = $this->createAnalyzableSession();

        // Add completed attempt with orphaned/deleted student & null created_by
        DB::table('exam_attempts')->insert([
            'exam_session_id' => $session->id,
            'student_id' => 999999,
            'start_time' => Carbon::now()->subMinutes(30),
            'end_time' => Carbon::now()->subMinutes(5),
            'score' => 80,
            'status' => 'completed',
            'cheat_count' => 0,
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Main view renders CTT sections, in_progress warning, and deleted student fallback cleanly
        $response = $this->actingAs($this->admin)->get(route('admin.recap.item_analysis', [
            'exam_session_id' => $session->id,
        ]));
        $response->assertOk()
            ->assertSee('Kualitas Butir &amp; Pengecoh', false)
            ->assertSee('Matriks Jawaban Siswa')
            ->assertSee('Siswa Dihapus')
            ->assertSee('1 peserta masih mengerjakan')
            ->assertSee('Ditolak / Cek Kunci')
            ->assertSee('Export Excel');

        // 2. Filter by VII-A only (4 students)
        $filtered = $this->actingAs($this->admin)->get(route('admin.recap.item_analysis', [
            'exam_session_id' => $session->id,
            'student_group_id' => $this->groupA->id,
        ]));
        $filtered->assertOk()
            ->assertSee('4 peserta selesai dianalisis')
            ->assertSee('Siswa 1')
            ->assertDontSee('Siswa 5');

        // 3. Print view renders cleanly
        $print = $this->actingAs($this->admin)->get(route('admin.recap.print_item_analysis', [
            'exam_session_id' => $session->id,
            'student_group_id' => $this->groupA->id,
        ]));
        $print->assertOk()
            ->assertSee('LAPORAN ANALISIS BUTIR SOAL')
            ->assertSee('Analisis Kualitas Butir Soal')
            ->assertSee('Matriks Jawaban Peserta');

        // 4. Excel export downloads xlsx cleanly
        $export = $this->actingAs($this->admin)->get(route('admin.recap.export_item_analysis', [
            'exam_session_id' => $session->id,
        ]));
        $export->assertOk();
        $this->assertStringContainsString(
            '.xlsx',
            (string) $export->headers->get('content-disposition')
        );
    }

    public function test_item_analysis_enforces_pengajar_and_institution_ownership(): void
    {
        [$session] = $this->createAnalyzableSession();

        // Pengajar assigned to subject can view & export
        $this->actingAs($this->teacher)
            ->get(route('pengajar.recap.item_analysis', ['exam_session_id' => $session->id]))
            ->assertOk()
            ->assertSee('PTS Matematika');

        $this->actingAs($this->teacher)
            ->get(route('pengajar.recap.print_item_analysis', ['exam_session_id' => $session->id]))
            ->assertOk();

        // Unassigned subject session for pengajar is blocked
        $otherPackage = ExamPackage::create([
            'subject_id' => $this->otherSubject->id,
            'name' => 'Paket IPA',
            'created_by' => $this->admin->id,
        ]);
        $otherSession = ExamSession::create([
            'title' => 'Ujian IPA',
            'subject_id' => $this->otherSubject->id,
            'exam_package_id' => $otherPackage->id,
            'start_time' => Carbon::now()->subHour(),
            'end_time' => Carbon::now()->addHour(),
            'duration' => 60,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->teacher)
            ->get(route('pengajar.recap.print_item_analysis', ['exam_session_id' => $otherSession->id]))
            ->assertStatus(403);

        // Other institution admin cannot print or export (Multitenantable returns 404 or authorize returns 403)
        $otherPrint = $this->actingAs($this->otherAdmin)
            ->get(route('admin.recap.print_item_analysis', ['exam_session_id' => $session->id]));
        $this->assertContains($otherPrint->getStatusCode(), [403, 404]);

        $otherExport = $this->actingAs($this->otherAdmin)
            ->get(route('admin.recap.export_item_analysis', ['exam_session_id' => $session->id]));
        $this->assertContains($otherExport->getStatusCode(), [403, 404]);
    }
}
