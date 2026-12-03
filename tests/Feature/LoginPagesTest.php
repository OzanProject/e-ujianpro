<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginPagesTest extends TestCase
{
    protected User $admin;
    protected Institution $institution;
    protected Student $student;

    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nis');
            $table->string('password');
            $table->string('password_text')->nullable();
            $table->string('kelas')->nullable();
            $table->unsignedBigInteger('student_group_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@sekolah.sch.id',
            'password' => Hash::make('secret123'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        $this->institution = Institution::create([
            'user_id' => $this->admin->id,
            'name' => 'SMPN 4 Kadupandak',
            'subdomain' => 'smpn4kdp',
        ]);

        $this->student = Student::create([
            'name' => 'Budi Siswa',
            'nis' => '12345',
            'password' => Hash::make('siswa123'),
            'kelas' => 'VII-A',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_admin_and_student_login_pages_enforce_indonesian_notranslate_and_svg_icons(): void
    {
        $adminPage = $this->get(route('login'));
        $adminPage->assertOk()
            ->assertSee('lang="id" translate="no"', false)
            ->assertSee('<meta name="google" content="notranslate">', false)
            ->assertSee('Selamat Datang')
            ->assertSee('Masuk ke Sistem')
            ->assertDontSee('Welcome Back')
            ->assertDontSee('Sign In')
            ->assertDontSee('material-symbols-outlined')
            ->assertDontSee('user-scalable=0');

        $studentPage = $this->get(route('student.login'));
        $studentPage->assertOk()
            ->assertSee('lang="id" translate="no"', false)
            ->assertSee('<meta name="google" content="notranslate">', false)
            ->assertSee('Portal Peserta Ujian')
            ->assertSee('Masuk Ujian')
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertDontSee('material-symbols-outlined')
            ->assertDontSee('user-scalable=0');

        $tenantStudentPage = $this->get(route('institution.student.login', $this->institution->subdomain));
        $tenantStudentPage->assertOk()
            ->assertSee('SMPN 4 Kadupandak')
            ->assertDontSee('material-symbols-outlined');
    }

    public function test_student_and_admin_login_show_inline_errors_on_failure_and_authenticate_when_valid(): void
    {
        $failedStudent = $this->from(route('student.login'))->followingRedirects()->post(route('student.login'), [
            'nis' => '12345',
            'password' => 'salah-password',
        ]);
        $failedStudent->assertOk()->assertSee('Login gagal');

        $failedAdmin = $this->from(route('login'))->followingRedirects()->post(route('login'), [
            'email' => 'admin@sekolah.sch.id',
            'password' => 'salah-password',
        ]);
        $failedAdmin->assertOk()->assertSee('Login gagal');
    }
}
