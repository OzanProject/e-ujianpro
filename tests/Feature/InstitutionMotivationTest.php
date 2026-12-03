<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstitutionMotivationTest extends TestCase
{
    protected User $admin;
    protected User $otherAdmin;
    protected Institution $institution;
    protected Institution $otherInstitution;
    protected Student $student;
    protected Student $otherStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestingSchema();

        $this->admin = User::create([
            'name' => 'Admin Sekolah A',
            'email' => 'admin-a@sekolah.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        $this->institution = Institution::create([
            'user_id' => $this->admin->id,
            'name' => 'SMPN 4 Kadupandak',
            'subdomain' => 'smpn4kdp',
        ]);

        $this->otherAdmin = User::create([
            'name' => 'Admin Sekolah B',
            'email' => 'admin-b@sekolah.sch.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        $this->otherInstitution = Institution::create([
            'user_id' => $this->otherAdmin->id,
            'name' => 'SMP Lain',
            'subdomain' => 'smplain',
        ]);

        $this->student = Student::create([
            'name' => 'Siti Siswa',
            'nis' => '10001',
            'password' => Hash::make('password'),
            'kelas' => 'VII-A',
            'created_by' => $this->admin->id,
        ]);

        $this->otherStudent = Student::create([
            'name' => 'Budi Sekolah B',
            'nis' => '20001',
            'password' => Hash::make('password'),
            'kelas' => 'VII-A',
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
            $table->string('role')->default('admin_lembaga');
            $table->string('status')->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->string('dinas_name')->nullable();
            $table->string('npsn')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('type')->nullable();
            $table->string('head_master')->nullable();
            $table->string('nip_head_master')->nullable();
            $table->string('academic_year')->nullable();
            $table->text('student_motivation')->nullable();
            $table->string('student_motivation_author', 120)->nullable();
            $table->boolean('show_student_motivation')->default(true);
            $table->string('subdomain')->unique();
            $table->string('logo')->nullable();
            $table->string('logo_kiri')->nullable();
            $table->string('logo_kanan')->nullable();
            $table->string('signature')->nullable();
            $table->string('stamp')->nullable();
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

        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('exam_package_id')->nullable();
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

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nis');
            $table->string('password');
            $table->string('password_text')->nullable();
            $table->string('kelas')->nullable();
            $table->string('jurusan')->nullable();
            $table->unsignedBigInteger('student_group_id')->nullable();
            $table->unsignedBigInteger('exam_room_id')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function test_school_admin_can_configure_motivation_and_student_dashboard_displays_it(): void
    {
        $editPage = $this->actingAs($this->admin)->get(route('admin.institution.index'));
        $editPage->assertOk()
            ->assertSee('Kata-Kata Motivasi Dashboard Siswa')
            ->assertSee('name="student_motivation"', false)
            ->assertSee('name="student_motivation_author"', false)
            ->assertSee('name="show_student_motivation"', false);

        $response = $this->actingAs($this->admin)->put(route('admin.institution.update'), [
            'name' => $this->institution->name,
            'subdomain' => $this->institution->subdomain,
            'student_motivation' => 'Jujur lebih utama daripada nilai semata. Semangat ujian!',
            'student_motivation_author' => 'Kepala SMPN 4 Kadupandak',
            'show_student_motivation' => '1',
        ]);

        $response->assertRedirect(route('admin.institution.index'));

        $this->assertDatabaseHas('institutions', [
            'id' => $this->institution->id,
            'student_motivation' => 'Jujur lebih utama daripada nilai semata. Semangat ujian!',
            'student_motivation_author' => 'Kepala SMPN 4 Kadupandak',
            'show_student_motivation' => 1,
        ]);

        // Student of Sekolah A sees custom motivation
        $this->actingAs($this->student, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Pesan Semangat Hari Ini')
            ->assertSee('Jujur lebih utama daripada nilai semata. Semangat ujian!')
            ->assertSee('Kepala SMPN 4 Kadupandak');

        // Student of Sekolah B does NOT see Sekolah A's motivation
        $this->actingAs($this->otherStudent, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Jujur lebih utama daripada nilai semata. Semangat ujian!')
            ->assertSee(Institution::DEFAULT_STUDENT_MOTIVATION);
    }

    public function test_school_admin_can_hide_motivation_banner_or_fallback_to_default(): void
    {
        // Unchecked show_student_motivation hides the card on student dashboard
        $this->actingAs($this->admin)->put(route('admin.institution.update'), [
            'name' => $this->institution->name,
            'subdomain' => $this->institution->subdomain,
            'student_motivation' => 'Pesan tersimpan tapi nonaktif',
        ])->assertRedirect(route('admin.institution.index'));

        $this->actingAs($this->student, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Pesan Semangat Hari Ini')
            ->assertDontSee('Pesan tersimpan tapi nonaktif');

        // Re-enable with empty custom text -> renders default motivational quote
        $this->actingAs($this->admin)->put(route('admin.institution.update'), [
            'name' => $this->institution->name,
            'subdomain' => $this->institution->subdomain,
            'student_motivation' => '',
            'show_student_motivation' => '1',
        ])->assertRedirect(route('admin.institution.index'));

        $this->actingAs($this->student, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Pesan Semangat Hari Ini')
            ->assertSee(Institution::DEFAULT_STUDENT_MOTIVATION);
    }
}
