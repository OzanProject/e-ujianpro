<?php

namespace Tests\Feature;

use App\Imports\TeachersImport;
use App\Models\ExamPackage;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    protected User $admin;
    protected User $operator;
    protected User $otherAdmin;
    protected Subject $subjectMath;
    protected Subject $subjectIndo;
    protected Subject $otherSubject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestingSchema();

        $this->admin = User::create([
            'name' => 'Admin SMPN A',
            'email' => 'admina@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->admin->id,
            'name' => 'SMPN A',
            'subdomain' => 'smpna',
        ]);

        $this->operator = User::create([
            'name' => 'Operator SMPN A',
            'email' => 'operatora@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->otherAdmin = User::create([
            'name' => 'Admin SMPN B',
            'email' => 'adminb@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->otherAdmin->id,
            'name' => 'SMPN B',
            'subdomain' => 'smpnb',
        ]);

        $this->subjectMath = Subject::create([
            'code' => 'MTK',
            'name' => 'Matematika',
            'created_by' => $this->admin->id,
        ]);

        $this->subjectIndo = Subject::create([
            'code' => 'BIN',
            'name' => 'Bahasa Indonesia',
            'created_by' => $this->admin->id,
        ]);

        $this->otherSubject = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'FIS',
            'name' => 'Fisika Sekolah Lain',
            'created_by' => $this->otherAdmin->id,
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

        Schema::create('exam_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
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
            $table->boolean('is_active')->default(true);
            $table->boolean('show_score')->default(true);
            $table->string('token')->nullable();
            $table->string('target_kelas')->nullable();
            $table->integer('kkm')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_session_proctors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_session_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('exam_room_id');
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->timestamps();
        });

        Schema::create('tag_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tag_id');
            $table->unsignedBigInteger('user_id');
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

        Schema::create('question_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('name');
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

        Schema::create('question_tag', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('tag_id');
        });

        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_package_question', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_package_id');
            $table->unsignedBigInteger('question_id');
        });
    }

    public function test_index_displays_subjects_stats_filters_and_sorts_a_to_z(): void
    {
        $t1 = User::create([
            'name' => 'Zulfa Guru',
            'email' => 'zulfa@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $t1->subjects()->sync([$this->subjectMath->id]);

        $t2 = User::create([
            'name' => 'Ahmad Guru',
            'email' => 'ahmad@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);
        $t2->subjects()->sync([$this->subjectIndo->id]);

        // Cross-institution teacher should never appear
        User::create([
            'name' => 'Budi Sekolah Lain',
            'email' => 'budi@other.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->otherAdmin->id,
        ]);

        $res = $this->actingAs($this->admin)->get(route('admin.teacher.index'));
        $res->assertStatus(200);
        $res->assertSeeInOrder(['Ahmad Guru', 'Zulfa Guru']);
        $res->assertSee('Matematika');
        $res->assertSee('Bahasa Indonesia');
        $res->assertDontSee('Budi Sekolah Lain');
        $res->assertViewHas('stats', [
            'total' => 2,
            'active' => 1,
            'pending' => 1,
            'suspended' => 0,
        ]);

        // Filter by subject + search
        $filtered = $this->actingAs($this->admin)->get(route('admin.teacher.index', [
            'subject_id' => $this->subjectMath->id,
            'status' => 'active',
        ]));
        $filtered->assertStatus(200);
        $filtered->assertSee('Zulfa Guru');
        $filtered->assertDontSee('Ahmad Guru');
    }

    public function test_store_and_update_enforce_scoped_subjects_and_lowercase_email(): void
    {
        // Reject subject from another institution
        $invalidStore = $this->actingAs($this->admin)->post(route('admin.teacher.store'), [
            'name' => 'Siti Guru',
            'email' => 'SITI@TEST.SCH.ID',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subjects' => [$this->otherSubject->id],
        ]);
        $invalidStore->assertSessionHasErrors('subjects.0');

        // Valid store
        $validStore = $this->actingAs($this->admin)->post(route('admin.teacher.store'), [
            'name' => 'Siti Guru',
            'email' => '  SITI@TEST.SCH.ID  ',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subjects' => [$this->subjectMath->id],
        ]);
        $validStore->assertRedirect(route('admin.teacher.index'));

        $teacher = User::where('email', 'siti@test.sch.id')->firstOrFail();
        $this->assertEquals('active', $teacher->status);
        $this->assertEquals($this->admin->id, $teacher->created_by);
        $this->assertTrue($teacher->subjects->contains($this->subjectMath->id));

        // Update subjects + status actions
        $updateRes = $this->actingAs($this->admin)->put(route('admin.teacher.update', $teacher->id), [
            'name' => 'Siti Guru Updated',
            'email' => 'siti@test.sch.id',
            'subjects' => [$this->subjectMath->id, $this->subjectIndo->id],
        ]);
        $updateRes->assertRedirect(route('admin.teacher.index'));
        $this->assertEquals(2, $teacher->fresh()->subjects()->count());

        $this->actingAs($this->admin)->post(route('admin.teacher.suspend', $teacher->id))->assertRedirect();
        $this->assertEquals('suspended', $teacher->fresh()->status);

        $this->actingAs($this->admin)->post(route('admin.teacher.activate', $teacher->id))->assertRedirect();
        $this->assertEquals('active', $teacher->fresh()->status);

        // Cross-institution admin gets 404
        $this->actingAs($this->otherAdmin)->delete(route('admin.teacher.destroy', $teacher->id))->assertStatus(404);
    }

    public function test_assign_and_store_proctor_enforce_institution_scope_and_deduplicate(): void
    {
        $teacher = User::create([
            'name' => 'Pengawas Satu',
            'email' => 'pengawas1@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $session = ExamSession::create([
            'title' => 'UTS MTK',
            'subject_id' => $this->subjectMath->id,
            'start_time' => Carbon::now(),
            'end_time' => Carbon::now()->addHours(2),
            'duration' => 60,
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $room = ExamRoom::create([
            'name' => 'Ruang 01',
            'created_by' => $this->admin->id,
        ]);

        $otherSession = ExamSession::create([
            'title' => 'UTS Sekolah Lain',
            'subject_id' => $this->otherSubject->id,
            'start_time' => Carbon::now(),
            'end_time' => Carbon::now()->addHours(2),
            'duration' => 60,
            'is_active' => true,
            'created_by' => $this->otherAdmin->id,
        ]);

        // Page renders cleanly
        $this->actingAs($this->admin)
            ->get(route('admin.teacher.assign_proctor', $teacher->id))
            ->assertStatus(200)
            ->assertSee('UTS MTK')
            ->assertDontSee('UTS Sekolah Lain');

        // Cross-institution session rejected
        $badAssign = $this->actingAs($this->admin)->post(route('admin.teacher.store_proctor', $teacher->id), [
            'assignments' => [
                ['exam_session_id' => $otherSession->id, 'exam_room_id' => $room->id],
            ],
        ]);
        $badAssign->assertSessionHasErrors('assignments.0.exam_session_id');

        // Duplicate pairs are deduplicated cleanly
        $goodAssign = $this->actingAs($this->admin)->post(route('admin.teacher.store_proctor', $teacher->id), [
            'assignments' => [
                ['exam_session_id' => $session->id, 'exam_room_id' => $room->id],
                ['exam_session_id' => $session->id, 'exam_room_id' => $room->id],
            ],
        ]);
        $goodAssign->assertRedirect(route('admin.teacher.index'));

        $this->assertEquals(1, DB::table('exam_session_proctors')->where('user_id', $teacher->id)->count());

        // Deleting teacher cleans pivots
        $this->actingAs($this->admin)->delete(route('admin.teacher.destroy', $teacher->id))->assertRedirect();
        $this->assertEquals(0, DB::table('exam_session_proctors')->where('user_id', $teacher->id)->count());
    }

    public function test_teachers_import_by_operator_uses_institution_owner_and_normalizes_email(): void
    {
        $this->actingAs($this->operator);
        $importer = new TeachersImport();

        $importer->model([
            'nama_lengkap' => 'Guru Operator Import',
            'email' => '  GURU.IMPORT@TEST.SCH.ID ',
            'mata_pelajaran' => 'Matematika, Bahasa Inggris',
        ]);

        $this->assertEquals(1, $importer->importedCount);

        $teacher = User::where('email', 'guru.import@test.sch.id')->first();
        $this->assertNotNull($teacher);
        $this->assertEquals($this->admin->id, $teacher->created_by);

        $newSubject = Subject::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'Bahasa Inggris')
            ->first();
        $this->assertNotNull($newSubject);
        $this->assertTrue($teacher->subjects()->where('subjects.id', $this->subjectMath->id)->exists());
        $this->assertTrue($teacher->subjects()->where('subjects.id', $newSubject->id)->exists());

        // Re-importing with another subject keeps previously assigned subjects
        $importer2 = new TeachersImport();
        $importer2->model([
            'nama_lengkap' => 'Guru Operator Import',
            'email' => 'guru.import@test.sch.id',
            'mata_pelajaran' => 'Bahasa Indonesia',
        ]);
        $this->assertEquals(3, $teacher->fresh()->subjects()->count());
    }

    public function test_reset_password_sets_default_12345678_and_enforces_ownership(): void
    {
        $teacher = User::create([
            'name' => "Syafi'i Guru",
            'email' => 'syafii@test.sch.id',
            'password' => Hash::make('oldpassword999'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        // Cross-institution reset blocked
        $this->actingAs($this->otherAdmin)
            ->post(route('admin.teacher.reset_password', $teacher->id))
            ->assertStatus(404);
        $this->assertTrue(Hash::check('oldpassword999', $teacher->fresh()->password));

        // Own institution reset sets password to 12345678
        $res = $this->actingAs($this->admin)
            ->post(route('admin.teacher.reset_password', $teacher->id));
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $this->assertTrue(Hash::check('12345678', $teacher->fresh()->password));

        // Ensure index renders cleanly even with apostrophe in teacher name
        $this->actingAs($this->admin)
            ->get(route('admin.teacher.index'))
            ->assertStatus(200)
            ->assertSee('Reset Password (12345678)');
    }

    public function test_bulk_reset_password_and_bulk_destroy_for_teachers_and_operators_enforce_ownership(): void
    {
        $t1 = User::create([
            'name' => 'Bulk Guru 1',
            'email' => 'bulkt1@test.sch.id',
            'password' => Hash::make('old111'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $t2 = User::create([
            'name' => 'Bulk Guru 2',
            'email' => 'bulkt2@test.sch.id',
            'password' => Hash::make('old222'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $otherTeacher = User::create([
            'name' => 'Guru Lembaga Lain',
            'email' => 'otherteacher@test.sch.id',
            'password' => Hash::make('otherpass'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->otherAdmin->id,
        ]);

        // Cross-institution teacher ID in bulk reset must fail validation
        $this->actingAs($this->admin)
            ->post(route('admin.teacher.bulk_reset_password'), [
                'ids' => [$t1->id, $otherTeacher->id],
            ])
            ->assertSessionHasErrors('ids.1');

        // Bulk reset password succeeds for owned teachers
        $this->actingAs($this->admin)
            ->post(route('admin.teacher.bulk_reset_password'), [
                'ids' => [$t1->id, $t2->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('12345678', $t1->fresh()->password));
        $this->assertTrue(Hash::check('12345678', $t2->fresh()->password));
        $this->assertTrue(Hash::check('otherpass', $otherTeacher->fresh()->password));

        // Bulk destroy teachers deletes owned teachers cleanly
        $this->actingAs($this->admin)
            ->post(route('admin.teacher.bulk_destroy'), [
                'ids' => [$t1->id, $t2->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $t1->id]);
        $this->assertDatabaseMissing('users', ['id' => $t2->id]);
        $this->assertDatabaseHas('users', ['id' => $otherTeacher->id]);

        // Operator index, single reset, bulk reset, and bulk destroy
        $op2 = User::create([
            'name' => 'Operator Dua',
            'email' => 'op2@test.sch.id',
            'password' => Hash::make('oldop'),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.operator.index'))
            ->assertStatus(200)
            ->assertSee('Operator Dua')
            ->assertSee('Reset Password (12345678)');

        $this->actingAs($this->admin)
            ->post(route('admin.operator.bulk_reset_password'), [
                'ids' => [$this->operator->id, $op2->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('12345678', $op2->fresh()->password));

        $this->actingAs($this->admin)
            ->post(route('admin.operator.bulk_destroy'), [
                'ids' => [$op2->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $op2->id]);
    }

    public function test_teacher_and_operator_export_pdf_render_f4_layout_and_enforce_scope(): void
    {
        $teacher = User::create([
            'name' => 'Guru PDF Satu',
            'email' => 'gurupdf@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $teacher->subjects()->sync([$this->subjectMath->id]);

        User::create([
            'name' => 'Guru Lembaga Lain PDF',
            'email' => 'gurulainpdf@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->otherAdmin->id,
        ]);

        $teacherPdf = $this->actingAs($this->admin)->get(route('admin.teacher.export_pdf', [
            'subject_id' => $this->subjectMath->id,
            'print_date' => '2026-12-03',
        ]));
        $teacherPdf->assertStatus(200);
        $teacherPdf->assertSee('215mm 330mm portrait', false);
        $teacherPdf->assertSee('DAFTAR DATA GURU / PENGAJAR');
        $teacherPdf->assertSee('SMPN A');
        $teacherPdf->assertSee('Guru PDF Satu');
        $teacherPdf->assertSee('Matematika');
        $teacherPdf->assertDontSee('Guru Lembaga Lain PDF');

        $operatorPdf = $this->actingAs($this->admin)->get(route('admin.operator.export_pdf'));
        $operatorPdf->assertStatus(200);
        $operatorPdf->assertSee('215mm 330mm portrait', false);
        $operatorPdf->assertSee('DAFTAR DATA OPERATOR LEMBAGA');
        $operatorPdf->assertSee('Operator SMPN A');
    }

    public function test_teacher_teaching_tags_filter_index_questions_and_exam_packages(): void
    {
        // Admin creates Pa Risjan (MTK + Tag Kelas 7) and Pa Nurjaman (MTK + Tag Kelas 9)
        $this->actingAs($this->admin)->post(route('admin.teacher.store'), [
            'name' => 'Pa Risjan',
            'email' => 'risjan@test.sch.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subjects' => [$this->subjectMath->id],
            'new_tags' => 'Kelas 7',
        ])->assertRedirect(route('admin.teacher.index'));

        $this->actingAs($this->admin)->post(route('admin.teacher.store'), [
            'name' => 'Pa Nurjaman',
            'email' => 'nurjaman@test.sch.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'subjects' => [$this->subjectMath->id],
            'new_tags' => 'Kelas 9',
        ])->assertRedirect(route('admin.teacher.index'));

        // Unrestricted teacher (no tags)
        $unrestricted = User::create([
            'name' => 'Guru Umum MTK',
            'email' => 'umum@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $unrestricted->subjects()->sync([$this->subjectMath->id]);

        $tag7 = Tag::where('name', 'Kelas 7')->firstOrFail();
        $tag9 = Tag::where('name', 'Kelas 9')->firstOrFail();

        // /admin/teacher shows tags & filters by tag_id
        $indexRes = $this->actingAs($this->admin)->get(route('admin.teacher.index', ['tag_id' => $tag7->id]));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Pa Risjan');
        $indexRes->assertSee('Kelas 7');
        $indexRes->assertDontSee('Pa Nurjaman');

        // Create two Math questions with different tags
        $q7 = Question::withoutGlobalScope('created_by')->create([
            'subject_id' => $this->subjectMath->id,
            'content' => 'Soal Pecahan Kelas 7 Unik',
            'type' => 'essay',
            'created_by' => $this->admin->id,
        ]);
        $q7->tags()->sync([$tag7->id]);

        $q9 = Question::withoutGlobalScope('created_by')->create([
            'subject_id' => $this->subjectMath->id,
            'content' => 'Soal Persamaan Kuadrat Kelas 9 Unik',
            'type' => 'essay',
            'created_by' => $this->admin->id,
        ]);
        $q9->tags()->sync([$tag9->id]);

        $paRisjan = User::where('email', 'risjan@test.sch.id')->firstOrFail();

        // Pa Risjan only sees Kelas 7 questions on Bank Soal
        $qIndexRisjan = $this->actingAs($paRisjan)->get(route('pengajar.question.index'));
        $qIndexRisjan->assertStatus(200);
        $qIndexRisjan->assertSee('Soal Pecahan Kelas 7 Unik');
        $qIndexRisjan->assertDontSee('Soal Persamaan Kuadrat Kelas 9 Unik');

        // Pa Risjan is blocked (403) from editing Pa Nurjaman's Kelas 9 question
        $this->actingAs($paRisjan)
            ->get(route('pengajar.question.edit', $q9->id))
            ->assertStatus(403);

        // Pa Risjan creating a new question without specifying tags auto-attaches Kelas 7
        $this->actingAs($paRisjan)->post(route('pengajar.question.store'), [
            'subject_id' => $this->subjectMath->id,
            'type' => 'essay',
            'difficulty' => 'easy',
            'content' => 'Soal Baru Dari Pa Risjan',
        ])->assertRedirect();

        $newQuestion = Question::withoutGlobalScope('created_by')
            ->where('content', 'Soal Baru Dari Pa Risjan')
            ->firstOrFail();
        $this->assertTrue($newQuestion->tags()->where('tags.id', $tag7->id)->exists());

        // ExamPackage question picker also filters to Kelas 7 for Pa Risjan
        $pkg = ExamPackage::withoutGlobalScope('created_by')->create([
            'subject_id' => $this->subjectMath->id,
            'name' => 'Paket MTK 7',
            'created_by' => $this->admin->id,
        ]);
        $pkgShow = $this->actingAs($paRisjan)->get(route('pengajar.exam_package.show', $pkg->id));
        $pkgShow->assertStatus(200);
        $pkgShow->assertSee('Soal Pecahan Kelas 7 Unik');
        $pkgShow->assertDontSee('Soal Persamaan Kuadrat Kelas 9 Unik');

        // Unrestricted teacher still sees both Kelas 7 & Kelas 9
        $qIndexUnrestricted = $this->actingAs($unrestricted)->get(route('pengajar.question.index'));
        $qIndexUnrestricted->assertStatus(200);
        $qIndexUnrestricted->assertSee('Soal Pecahan Kelas 7 Unik');
        $qIndexUnrestricted->assertSee('Soal Persamaan Kuadrat Kelas 9 Unik');

        // TeachersImport supports tingkat/tag column
        $this->actingAs($this->admin);
        $importer = new TeachersImport();
        $importer->model([
            'nama_lengkap' => 'Bu Siti Kelas 8',
            'email' => 'siti8@test.sch.id',
            'mata_pelajaran' => 'Matematika',
            'tingkat' => 'Kelas 8',
        ]);
        $siti8 = User::where('email', 'siti8@test.sch.id')->firstOrFail();
        $this->assertTrue($siti8->tags()->where('name', 'Kelas 8')->exists());
    }
}
