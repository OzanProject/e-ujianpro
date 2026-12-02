<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\ExamPackage;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\Institution;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExamSessionManagementTest extends TestCase
{
    protected User $adminA;
    protected User $operatorA;
    protected User $pengajarA;
    protected User $adminB;
    protected Subject $subjectBioA;
    protected Subject $subjectMtkA;
    protected Subject $subjectFisB;
    protected ExamType $typeA;
    protected ExamType $typeB;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('admin_lembaga');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name')->nullable();
            $table->string('subdomain')->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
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

        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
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
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->integer('duration')->default(60);
            $table->text('description')->nullable();
            $table->string('target_kelas')->nullable();
            $table->integer('kkm')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_score')->default(true);
            $table->string('token')->nullable();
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

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_session_id');
            $table->unsignedBigInteger('student_id');
            $table->dateTime('start_time')->nullable();
            $table->string('status')->default('in_progress');
            $table->float('score')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $this->adminA = User::create([
            'name' => 'Admin A',
            'email' => 'admina@session.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);
        Institution::create(['user_id' => $this->adminA->id, 'name' => 'Sekolah A', 'subdomain' => 'sekolaha']);

        $this->operatorA = User::create([
            'name' => 'Operator A',
            'email' => 'operatora@session.test',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => $this->adminA->id,
        ]);

        $this->pengajarA = User::create([
            'name' => 'Guru Biologi',
            'email' => 'gurua@session.test',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->adminA->id,
        ]);

        $this->adminB = User::create([
            'name' => 'Admin B',
            'email' => 'adminb@session.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);
        Institution::create(['user_id' => $this->adminB->id, 'name' => 'Sekolah B', 'subdomain' => 'sekolahb']);

        $this->subjectMtkA = Subject::create(['code' => 'MTK', 'name' => 'Matematika', 'created_by' => $this->adminA->id]);
        $this->subjectBioA = Subject::create(['code' => 'BIO', 'name' => 'Biologi', 'created_by' => $this->adminA->id]);
        $this->subjectFisB = Subject::create(['code' => 'FIS', 'name' => 'Fisika', 'created_by' => $this->adminB->id]);

        $this->pengajarA->subjects()->attach($this->subjectBioA->id);

        $this->typeA = ExamType::create(['name' => 'UAS Ganjil', 'is_active' => true, 'created_by' => $this->adminA->id]);
        $this->typeB = ExamType::create(['name' => 'UAS Sekolah B', 'is_active' => true, 'created_by' => $this->adminB->id]);
    }

    public function test_index_filters_sorts_and_pengajar_urls_work_correctly(): void
    {
        $sessionMtk = ExamSession::create([
            'title' => 'Sesi Matematika',
            'subject_id' => $this->subjectMtkA->id,
            'exam_type_id' => $this->typeA->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(2),
            'duration' => 60,
            'target_kelas' => '7',
            'is_active' => true,
            'created_by' => $this->adminA->id,
        ]);

        $sessionBio = ExamSession::create([
            'title' => 'Sesi Biologi',
            'subject_id' => $this->subjectBioA->id,
            'exam_type_id' => $this->typeA->id,
            'start_time' => now()->addHours(3),
            'end_time' => now()->addHours(4),
            'duration' => 60,
            'target_kelas' => '8',
            'is_active' => false,
            'created_by' => $this->adminA->id,
        ]);

        // Token auto-generated on creating (without index write)
        $this->assertNotEmpty($sessionMtk->token);
        $this->assertNotEmpty($sessionBio->token);

        // Sort by subject_asc -> Biologi before Matematika
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_session.index', ['sort' => 'subject_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Sesi Biologi', 'Sesi Matematika']);

        // Filter by status=inactive -> only Sesi Biologi
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_session.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Sesi Biologi')
            ->assertDontSee('Sesi Matematika');

        // Search by token -> only Sesi Matematika
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_session.index', ['search' => $sessionMtk->token]))
            ->assertOk()
            ->assertSee('Sesi Matematika')
            ->assertDontSee('Sesi Biologi');

        // Pengajar view renders proper pengajar routes (no broken admin/pengajar URL)
        $pengajarPage = $this->actingAs($this->pengajarA, 'web')
            ->get(route('pengajar.exam_session.index'));
        $pengajarPage->assertOk()
            ->assertSee('Sesi Biologi')
            ->assertDontSee('Sesi Matematika')
            ->assertSee(route('pengajar.exam_session.regenerate_token', $sessionBio->id), false)
            ->assertSee(route('pengajar.exam_session.duplicate', $sessionBio->id), false)
            ->assertDontSee('admin/pengajar/exam_session', false);
    }

    public function test_store_sets_institution_owner_respects_show_score_false_and_validates_relations(): void
    {
        $pkgBio = ExamPackage::create([
            'subject_id' => $this->subjectBioA->id,
            'name' => 'Paket Bio',
            'created_by' => $this->adminA->id,
        ]);

        // Operator creates session with show_score omitted (unchecked)
        $this->actingAs($this->operatorA, 'web')
            ->post(route('admin.exam_session.store'), [
                'exam_type_id' => $this->typeA->id,
                'subject_id' => $this->subjectBioA->id,
                'exam_package_id' => $pkgBio->id,
                'start_time' => '2026-12-10 08:00:00',
                'end_time' => '2026-12-10 10:00:00',
                'duration' => 90,
                'target_kelas' => '7',
                'kkm' => 72,
            ])->assertRedirect(route('admin.exam_session.index'));

        $created = ExamSession::firstOrFail();
        $this->assertEquals($this->adminA->id, $created->created_by);
        $this->assertFalse((bool) $created->show_score);
        $this->assertTrue((bool) $created->is_active);
        $this->assertEquals(72, $created->kkm);
        $this->assertEquals(72.0, $created->getEffectiveKkm());
        $this->assertEquals('UAS Ganjil', $created->title);

        // Reject mismatched exam_package_id (Biologi package under Matematika session)
        $this->actingAs($this->adminA, 'web')
            ->post(route('admin.exam_session.store'), [
                'exam_type_id' => $this->typeA->id,
                'subject_id' => $this->subjectMtkA->id,
                'exam_package_id' => $pkgBio->id,
                'start_time' => '2026-12-10 08:00:00',
                'end_time' => '2026-12-10 10:00:00',
                'duration' => 60,
            ])->assertSessionHas('error');

        // Reject foreign institution exam_type_id
        $this->actingAs($this->adminA, 'web')
            ->post(route('admin.exam_session.store'), [
                'exam_type_id' => $this->typeB->id,
                'subject_id' => $this->subjectMtkA->id,
                'start_time' => '2026-12-10 08:00:00',
                'end_time' => '2026-12-10 10:00:00',
                'duration' => 60,
            ])->assertSessionHas('error');
    }

    public function test_destroy_blocks_when_attempts_exist_and_proctors_and_duplicate_enforce_ownership(): void
    {
        $session = ExamSession::create([
            'title' => 'UAS Biologi',
            'subject_id' => $this->subjectBioA->id,
            'exam_type_id' => $this->typeA->id,
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(2),
            'duration' => 60,
            'created_by' => $this->adminA->id,
        ]);

        $roomA = ExamRoom::create(['name' => 'Ruang 1', 'created_by' => $this->adminA->id]);
        $roomB = ExamRoom::create(['name' => 'Ruang Sekolah B', 'created_by' => $this->adminB->id]);

        // Store proctors: ignores foreign roomB, attaches valid pengajarA + roomA once
        $this->actingAs($this->adminA, 'web')
            ->post(route('admin.exam_session.proctors.store', $session->id), [
                'assignments' => [
                    ['user_id' => $this->pengajarA->id, 'exam_room_id' => $roomA->id],
                    ['user_id' => $this->pengajarA->id, 'exam_room_id' => $roomA->id],
                    ['user_id' => $this->pengajarA->id, 'exam_room_id' => $roomB->id],
                ],
            ])->assertRedirect(route('admin.exam_session.index'));

        $this->assertCount(1, $session->fresh()->proctors);

        // Duplicate copies session & proctor with new token
        $this->actingAs($this->adminA, 'web')
            ->post(route('admin.exam_session.duplicate', $session->id))
            ->assertRedirect(route('admin.exam_session.index'));

        $copy = ExamSession::where('id', '!=', $session->id)->firstOrFail();
        $this->assertEquals('UAS Biologi (Copy)', $copy->title);
        $this->assertNotEquals($session->token, $copy->token);
        $this->assertCount(1, $copy->proctors);

        // Session with attempt cannot be deleted
        ExamAttempt::create([
            'exam_session_id' => $session->id,
            'student_id' => 1,
            'status' => 'completed',
            'created_by' => $this->adminA->id,
        ]);

        $this->actingAs($this->adminA, 'web')
            ->delete(route('admin.exam_session.destroy', $session->id))
            ->assertRedirect(route('admin.exam_session.index'))
            ->assertSessionHas('error');

        $this->assertNotNull(ExamSession::find($session->id));

        // Empty copy CAN be deleted cleanly
        $this->actingAs($this->adminA, 'web')
            ->delete(route('admin.exam_session.destroy', $copy->id))
            ->assertRedirect(route('admin.exam_session.index'))
            ->assertSessionHas('success');

        $this->assertNull(ExamSession::find($copy->id));
    }
}
