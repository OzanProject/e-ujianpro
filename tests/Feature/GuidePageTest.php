<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuidePageTest extends TestCase
{
    protected User $admin;
    protected User $operator;
    protected User $teacher;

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
            $table->string('photo')->nullable();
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

        $this->admin = User::create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@guide.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->admin->id,
            'name' => 'SMPN 4 Kadupandak',
            'subdomain' => 'smpn4kdp',
        ]);

        $this->operator = User::create([
            'name' => 'Operator Sekolah',
            'email' => 'operator@guide.test',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->teacher = User::create([
            'name' => 'Guru Mapel',
            'email' => 'guru@guide.test',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_system_guide_renders_cleanly_for_admin_operator_and_pengajar(): void
    {
        // Admin Lembaga sees full admin links including Data Lembaga & Data Guru
        $this->actingAs($this->admin)
            ->get(route('admin.guide.index'))
            ->assertOk()
            ->assertSee('Buku Panduan Penggunaan Sistem')
            ->assertSee('Kata-Kata Motivasi Dashboard Siswa')
            ->assertSee('Tag / Tingkat Mengajar')
            ->assertSee('Analisis Butir Soal (CTT)')
            ->assertSee(route('admin.institution.index'), false)
            ->assertSee(route('admin.teacher.index'), false)
            ->assertSee(route('admin.question.index'), false)
            ->assertSee(route('admin.recap.item_analysis'), false);

        // Operator sees operational links, without admin-only institution/teacher settings links
        $this->actingAs($this->operator)
            ->get(route('admin.guide.index'))
            ->assertOk()
            ->assertSee(route('admin.student.index'), false)
            ->assertSee(route('admin.recap.item_analysis'), false)
            ->assertDontSee(route('admin.institution.index'), false)
            ->assertDontSee(route('admin.teacher.index'), false);

        // Pengajar sees pengajar-prefixed routes and no admin-only links
        $this->actingAs($this->teacher)
            ->get(route('admin.guide.index'))
            ->assertOk()
            ->assertSee(route('pengajar.question.index'), false)
            ->assertSee(route('pengajar.exam_package.index'), false)
            ->assertSee(route('pengajar.recap.item_analysis'), false)
            ->assertDontSee(route('admin.institution.index'), false)
            ->assertDontSee(route('admin.student.index'), false);
    }
}
