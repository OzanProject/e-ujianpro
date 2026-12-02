<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonitoringManagementTest extends TestCase
{
    protected User $superAdmin;
    protected User $adminA;
    protected User $adminB;
    protected User $pengajarBio;
    protected User $pengajarOther;
    protected Subject $subjectBio;
    protected Subject $subjectMtk;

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
            $table->unsignedBigInteger('exam_room_id')->nullable();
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

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nis');
            $table->string('nisn')->nullable();
            $table->string('password');
            $table->string('kelas')->nullable();
            $table->unsignedBigInteger('exam_room_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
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
            $table->dateTime('end_time')->nullable();
            $table->string('status')->default('in_progress');
            $table->float('score')->default(0);
            $table->integer('cheat_count')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@monitor.test',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $this->adminA = User::create([
            'name' => 'Admin A',
            'email' => 'admina@monitor.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);
        Institution::create(['user_id' => $this->adminA->id, 'name' => 'Sekolah A', 'subdomain' => 'sekolaha']);

        $this->adminB = User::create([
            'name' => 'Admin B',
            'email' => 'adminb@monitor.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);
        Institution::create(['user_id' => $this->adminB->id, 'name' => 'Sekolah B', 'subdomain' => 'sekolahb']);

        $this->pengajarBio = User::create([
            'name' => 'Guru Biologi',
            'email' => 'bio@monitor.test',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->adminA->id,
        ]);

        $this->pengajarOther = User::create([
            'name' => 'Guru Matematika',
            'email' => 'mtk@monitor.test',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->adminA->id,
        ]);

        $this->subjectBio = Subject::create(['code' => 'BIO', 'name' => 'Biologi', 'created_by' => $this->adminA->id]);
        $this->subjectMtk = Subject::create(['code' => 'MTK', 'name' => 'Matematika', 'created_by' => $this->adminA->id]);

        $this->pengajarBio->subjects()->attach($this->subjectBio->id);
        $this->pengajarOther->subjects()->attach($this->subjectMtk->id);
    }

    public function test_monitoring_index_prioritizes_active_sessions_renders_package_name_and_filters_properly(): void
    {
        $package = ExamPackage::create([
            'subject_id' => $this->subjectBio->id,
            'name' => 'Paket Biologi Inti',
            'created_by' => $this->adminA->id,
        ]);

        $completed = ExamSession::create([
            'title' => 'Sesi Sudah Selesai',
            'subject_id' => $this->subjectMtk->id,
            'start_time' => now()->subHours(4),
            'end_time' => now()->subHours(2),
            'duration' => 60,
            'is_active' => true,
            'created_by' => $this->adminA->id,
        ]);

        $active = ExamSession::create([
            'title' => 'Sesi Sedang Berjalan',
            'subject_id' => $this->subjectBio->id,
            'exam_package_id' => $package->id,
            'start_time' => now()->subMinutes(15),
            'end_time' => now()->addMinutes(45),
            'duration' => 60,
            'target_kelas' => '7',
            'is_active' => true,
            'created_by' => $this->adminA->id,
        ]);

        $upcoming = ExamSession::create([
            'title' => 'Sesi Belum Mulai',
            'subject_id' => $this->subjectBio->id,
            'start_time' => now()->addHours(2),
            'end_time' => now()->addHours(4),
            'duration' => 60,
            'is_active' => true,
            'created_by' => $this->adminA->id,
        ]);

        $inactive = ExamSession::create([
            'title' => 'Sesi Non-Aktif',
            'subject_id' => $this->subjectMtk->id,
            'start_time' => now()->subMinutes(10),
            'end_time' => now()->addMinutes(50),
            'duration' => 60,
            'is_active' => false,
            'created_by' => $this->adminA->id,
        ]);

        // Default order: Active -> Upcoming -> Completed -> Inactive
        $response = $this->actingAs($this->adminA, 'web')
            ->get(route('admin.monitoring.index'));

        $response->assertOk()
            ->assertSeeInOrder(['Sesi Sedang Berjalan', 'Sesi Belum Mulai', 'Sesi Sudah Selesai', 'Sesi Non-Aktif'])
            ->assertSee('Paket Biologi Inti')
            ->assertSee(route('proctor.monitor.show', ['subdomain' => 'sekolaha', 'session' => $active->id]), false);

        // Inactive session must NOT appear under status=active
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.monitoring.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Sesi Sedang Berjalan')
            ->assertDontSee('Sesi Non-Aktif');

        // Filter status=inactive shows only disabled session
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.monitoring.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Sesi Non-Aktif')
            ->assertDontSee('Sesi Sedang Berjalan');

        // Search by subject name + sort by subject_asc (Biologi before Matematika)
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.monitoring.index', ['sort' => 'subject_asc', 'search' => 'Biologi']))
            ->assertOk()
            ->assertSee('Sesi Sedang Berjalan')
            ->assertDontSee('Sesi Sudah Selesai');

        // Filter target_kelas=7
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.monitoring.index', ['target_kelas' => '7']))
            ->assertOk()
            ->assertSee('Sesi Sedang Berjalan')
            ->assertDontSee('Sesi Belum Mulai');
    }

    public function test_proctor_monitor_endpoints_enforce_institution_and_subject_ownership(): void
    {
        $sessionBio = ExamSession::create([
            'title' => 'Monitoring Biologi',
            'subject_id' => $this->subjectBio->id,
            'start_time' => now()->subMinutes(10),
            'end_time' => now()->addMinutes(50),
            'duration' => 60,
            'is_active' => true,
            'created_by' => $this->adminA->id,
        ]);

        $roomId = \DB::table('exam_rooms')->insertGetId([
            'name' => 'Lab Komputer 1',
            'created_by' => $this->adminA->id,
        ]);

        $student = Student::create([
            'name' => 'Siswa Uji',
            'nis' => '2026001',
            'password' => Hash::make('password'),
            'kelas' => 'VII-A',
            'exam_room_id' => $roomId,
            'created_by' => $this->adminA->id,
        ]);

        $attempt = ExamAttempt::create([
            'exam_session_id' => $sessionBio->id,
            'student_id' => $student->id,
            'start_time' => now()->subMinutes(5),
            'status' => 'in_progress',
            'cheat_count' => 1,
            'created_by' => $this->adminA->id,
        ]);

        // Another teacher without subject or proctor assignment is denied
        $this->actingAs($this->pengajarOther, 'web')
            ->get(route('proctor.monitor.show', ['subdomain' => 'sekolaha', 'session' => $sessionBio->id]))
            ->assertForbidden();

        // Cross-tenant admin is denied by tenant middleware / controller auth
        $this->actingAs($this->adminB, 'web')
            ->get(route('proctor.monitor.data', ['subdomain' => 'sekolaha', 'session' => $sessionBio->id]))
            ->assertForbidden();

        // Subject teacher can access show (with 7-col table, room, stats, XSS helper) and getData
        $this->actingAs($this->pengajarBio, 'web')
            ->get(route('proctor.monitor.show', ['subdomain' => 'sekolaha', 'session' => $sessionBio->id]))
            ->assertOk()
            ->assertSee('Monitoring Biologi')
            ->assertSee('Lab Komputer 1')
            ->assertSee('filterStatus')
            ->assertSee('filterRoom')
            ->assertSee('escapeHtml')
            ->assertSee('loadData(true)', false)
            ->assertSee('1x');

        $this->actingAs($this->pengajarBio, 'web')
            ->getJson(route('proctor.monitor.data', ['subdomain' => 'sekolaha', 'session' => $sessionBio->id]))
            ->assertOk()
            ->assertJsonFragment([
                'student_number' => '2026001',
                'room_name' => 'Lab Komputer 1',
            ]);

        // Resetting student attempt resets cheat_count without extending global session end_time
        $originalEndTime = $sessionBio->end_time->toDateTimeString();
        $this->actingAs($this->pengajarBio, 'web')
            ->postJson(route('proctor.monitor.reset', ['subdomain' => 'sekolaha', 'attempt' => $attempt->id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertEquals(0, $attempt->fresh()->cheat_count);
        $this->assertEquals($originalEndTime, $sessionBio->fresh()->end_time->toDateTimeString());

        // Super admin can monitor institution AND getData resolves school's students
        $this->actingAs($this->superAdmin, 'web')
            ->get(route('proctor.monitor.show', ['subdomain' => 'sekolaha', 'session' => $sessionBio->id]))
            ->assertOk();

        $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('proctor.monitor.data', ['subdomain' => 'sekolaha', 'session' => $sessionBio->id]))
            ->assertOk()
            ->assertJsonFragment(['student_name' => 'Siswa Uji']);
    }
}
