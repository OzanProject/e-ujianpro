<?php

namespace Tests\Feature;

use App\Imports\TeachersImport;
use App\Models\Institution;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SubjectManagementTest extends TestCase
{
    protected User $admin;
    protected User $otherAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestingSchema();

        $this->admin = User::create([
            'name' => 'Admin SMPN A',
            'email' => 'admin@smpna.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->admin->id,
            'name' => 'SMPN 4 Kadupandak',
            'subdomain' => 'smpn4',
        ]);

        $this->otherAdmin = User::create([
            'name' => 'Admin SMPN B',
            'email' => 'admin@smpnb.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->otherAdmin->id,
            'name' => 'SMPN Lain',
            'subdomain' => 'smpnlain',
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

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('subject_id');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->integer('duration')->default(60);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_store_creates_per_grade_subjects_and_displays_assigned_teachers_with_pdf_f4(): void
    {
        // Generate Matematika Kelas 7 & Kelas 9 in one submit
        $res = $this->actingAs($this->admin)->post(route('admin.subject.store'), [
            'code' => 'mtk',
            'name' => 'Matematika',
            'kkm' => 72,
            'levels' => ['7', '9'],
        ]);
        $res->assertRedirect(route('admin.subject.index'));
        $res->assertSessionHas('success');

        $mtk7 = Subject::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('code', 'MTK-7')
            ->firstOrFail();
        $mtk9 = Subject::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('code', 'MTK-9')
            ->firstOrFail();

        $this->assertEquals('Matematika Kelas 7', $mtk7->name);
        $this->assertEquals(72, $mtk7->kkm);
        $this->assertEquals('Matematika Kelas 9', $mtk9->name);

        // Assign distinct teachers per grade subject
        $paRisjan = User::create([
            'name' => 'Pa Risjan',
            'email' => 'risjan@smpna.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $paRisjan->subjects()->sync([$mtk7->id]);

        $paNurjaman = User::create([
            'name' => 'Pa Nurjaman',
            'email' => 'nurjaman@smpna.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $paNurjaman->subjects()->sync([$mtk9->id]);

        // Index shows both subjects sorted A-Z with their respective teachers
        $indexRes = $this->actingAs($this->admin)->get(route('admin.subject.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSeeInOrder(['Matematika Kelas 7', 'Matematika Kelas 9']);
        $indexRes->assertSee('Pa Risjan');
        $indexRes->assertSee('Pa Nurjaman');

        // Export PDF F4 renders cleanly
        $pdfRes = $this->actingAs($this->admin)->get(route('admin.subject.export_pdf'));
        $pdfRes->assertStatus(200);
        $pdfRes->assertSee('215mm 330mm portrait', false);
        $pdfRes->assertSee('DAFTAR MATA PELAJARAN & GURU PENGAMPU');
        $pdfRes->assertSee('Pa Risjan');
        $pdfRes->assertSee('Pa Nurjaman');

        // Teacher edit view shows subject codes clearly
        $teacherEditRes = $this->actingAs($this->admin)->get(route('admin.teacher.edit', $paRisjan->id));
        $teacherEditRes->assertStatus(200);
        $teacherEditRes->assertSee('MTK-7');
        $teacherEditRes->assertSee('MTK-9');
    }

    public function test_destroy_and_bulk_destroy_protect_used_subjects_and_enforce_ownership(): void
    {
        $usedSubject = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'BIN-7',
            'name' => 'Bahasa Indonesia Kelas 7',
            'created_by' => $this->admin->id,
        ]);
        $unusedSubject = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'BIN-8',
            'name' => 'Bahasa Indonesia Kelas 8',
            'created_by' => $this->admin->id,
        ]);
        $otherSubject = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'BIN-7',
            'name' => 'Bahasa Indonesia Sekolah Lain',
            'created_by' => $this->otherAdmin->id,
        ]);

        Question::withoutGlobalScope('created_by')->create([
            'subject_id' => $usedSubject->id,
            'content' => 'Soal 1',
            'created_by' => $this->admin->id,
        ]);

        // Deleting used subject is blocked
        $this->actingAs($this->admin)
            ->delete(route('admin.subject.destroy', $usedSubject->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('subjects', ['id' => $usedSubject->id]);

        // Bulk destroy skips used subject and deletes unused subject
        $this->actingAs($this->admin)
            ->post(route('admin.subject.bulk_destroy'), [
                'ids' => [$usedSubject->id, $unusedSubject->id],
            ])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('subjects', ['id' => $usedSubject->id]);
        $this->assertDatabaseMissing('subjects', ['id' => $unusedSubject->id]);

        // Cross-institution delete blocked
        $this->actingAs($this->admin)
            ->delete(route('admin.subject.destroy', $otherSubject->id))
            ->assertStatus(403);
    }

    public function test_teachers_import_preserves_grade_digit_in_auto_generated_subject_codes(): void
    {
        $this->actingAs($this->admin);
        $importer = new TeachersImport();

        $importer->model([
            'nama_lengkap' => 'Pa Risjan',
            'email' => 'risjan.imp@smpna.sch.id',
            'mata_pelajaran' => 'Matematika Kelas 7',
        ]);
        $importer->model([
            'nama_lengkap' => 'Pa Nurjaman',
            'email' => 'nurjaman.imp@smpna.sch.id',
            'mata_pelajaran' => 'Matematika Kelas 9',
        ]);

        $subj7 = Subject::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'Matematika Kelas 7')
            ->firstOrFail();
        $subj9 = Subject::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'Matematika Kelas 9')
            ->firstOrFail();

        $this->assertStringEndsWith('7', $subj7->code);
        $this->assertStringEndsWith('9', $subj9->code);
    }

    public function test_bulk_move_subject_moves_tagged_questions_and_enforces_ownership(): void
    {
        $mtkUmum = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'MTK',
            'name' => 'Matematika',
            'created_by' => $this->admin->id,
        ]);
        $mtk7 = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'MTK-7',
            'name' => 'Matematika Kelas 7',
            'created_by' => $this->admin->id,
        ]);
        $mtk9 = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'MTK-9',
            'name' => 'Matematika Kelas 9',
            'created_by' => $this->admin->id,
        ]);
        $otherSubject = Subject::withoutGlobalScope('created_by')->create([
            'code' => 'MTK-B',
            'name' => 'Matematika Sekolah Lain',
            'created_by' => $this->otherAdmin->id,
        ]);

        $q1 = Question::withoutGlobalScope('created_by')->create([
            'subject_id' => $mtkUmum->id,
            'content' => 'Soal Aljabar Kelas 7',
            'created_by' => $this->admin->id,
        ]);
        $q2 = Question::withoutGlobalScope('created_by')->create([
            'subject_id' => $mtkUmum->id,
            'content' => 'Soal Bangun Ruang Kelas 9',
            'created_by' => $this->admin->id,
        ]);

        $tagId = DB::table('tags')->insertGetId([
            'name' => 'Kelas 7',
            'slug' => 'kelas-7',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('question_tag')->insert(['question_id' => $q1->id, 'tag_id' => $tagId]);

        // Cross-institution move rejected
        $this->actingAs($this->admin)
            ->postJson(route('admin.question.bulk_move_subject'), [
                'ids' => [$q1->id],
                'target_subject_id' => $otherSubject->id,
            ])
            ->assertStatus(403);

        // Admin moves tagged q1 from MTK to Matematika Kelas 7 cleanly while preserving tag
        $res = $this->actingAs($this->admin)
            ->postJson(route('admin.question.bulk_move_subject'), [
                'ids' => [$q1->id],
                'target_subject_id' => $mtk7->id,
            ]);
        $res->assertStatus(200)->assertJson(['success' => true]);

        $this->assertEquals($mtk7->id, $q1->fresh()->subject_id);
        $this->assertEquals($mtkUmum->id, $q2->fresh()->subject_id);
        $this->assertDatabaseHas('question_tag', ['question_id' => $q1->id, 'tag_id' => $tagId]);

        // Pengajar assigned to MTK-7 only cannot move into unassigned MTK-9
        $paRisjan = User::create([
            'name' => 'Pa Risjan',
            'email' => 'risjan.move@smpna.sch.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
        $paRisjan->subjects()->sync([$mtk7->id]);

        $this->actingAs($paRisjan)
            ->postJson(route('pengajar.question.bulk_move_subject'), [
                'ids' => [$q1->id],
                'target_subject_id' => $mtk9->id,
            ])
            ->assertStatus(403);
        $this->assertEquals($mtk7->id, $q1->fresh()->subject_id);
    }
}
