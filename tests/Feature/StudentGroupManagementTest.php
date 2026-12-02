<?php

namespace Tests\Feature;

use App\Imports\StudentsImport;
use App\Models\Institution;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentGroupManagementTest extends TestCase
{
    protected User $admin;
    protected User $operator;
    protected User $otherAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestingSchema();

        $this->admin = User::create([
            'name' => 'Admin Sekolah A',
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
            'name' => 'Operator Sekolah A',
            'email' => 'operatora@test.sch.id',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->otherAdmin = User::create([
            'name' => 'Admin Sekolah B',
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

        Schema::create('student_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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
    }

    public function test_index_auto_syncs_student_classes_and_sorts_groups_alphabetically(): void
    {
        // Students with kelas text only (no student_group_id), including different casing & Roman/letter formats
        $s1Id = DB::table('students')->insertGetId([
            'name' => 'Siswa Satu',
            'nis' => '1001',
            'gender' => 'L',
            'password' => Hash::make('1001'),
            'kelas' => 'VII-A',
            'student_group_id' => null,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $s2Id = DB::table('students')->insertGetId([
            'name' => 'Siswa Dua',
            'nis' => '1002',
            'gender' => 'P',
            'password' => Hash::make('1002'),
            'kelas' => 'vii-a',
            'student_group_id' => null,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('students')->insert([
            'name' => 'Siswa IPA',
            'nis' => '1004',
            'gender' => 'P',
            'password' => Hash::make('1004'),
            'kelas' => 'IPA 1',
            'student_group_id' => null,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Existing group with student whose kelas is empty
        $existingGroupId = DB::table('student_groups')->insertGetId([
            'name' => 'VIII-B',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $s3Id = DB::table('students')->insertGetId([
            'name' => 'Siswa Tiga',
            'nis' => '1003',
            'gender' => 'L',
            'password' => Hash::make('1003'),
            'kelas' => null,
            'student_group_id' => $existingGroupId,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $indexResponse = $this->actingAs($this->admin)->get(route('admin.student_group.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSeeInOrder(['VII-A', 'VIII-B', 'IPA 1']);
        $indexResponse->assertViewHas('summary', [
            'total_groups' => 3,
            'total_male' => 2,
            'total_female' => 2,
            'total_students' => 4,
        ]);
        $indexResponse->assertSee('Total Keseluruhan');
        $indexResponse->assertSee('4 Siswa');

        // Calling manual sync endpoint afterward cleanly reports already synced
        $syncResponse = $this->actingAs($this->admin)->post(route('admin.student_group.sync'));
        $syncResponse->assertRedirect();
        $syncResponse->assertSessionHas('info');

        $createdGroup = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'VII-A')
            ->first();
        $this->assertNotNull($createdGroup);

        // Both s1 & s2 should be linked to the single deduplicated VII-A group
        $this->assertEquals($createdGroup->id, DB::table('students')->where('id', $s1Id)->value('student_group_id'));
        $this->assertEquals($createdGroup->id, DB::table('students')->where('id', $s2Id)->value('student_group_id'));
        $this->assertEquals('VII-A', DB::table('students')->where('id', $s2Id)->value('kelas'));

        // s3 with empty kelas should be backfilled from VIII-B
        $this->assertEquals('VIII-B', DB::table('students')->where('id', $s3Id)->value('kelas'));
    }

    public function test_student_index_auto_links_group_from_kelas_and_sorts_a_to_z(): void
    {
        DB::table('students')->insert([
            [
                'name' => 'Zaki Pratama',
                'nis' => '5001',
                'gender' => 'L',
                'password' => Hash::make('5001'),
                'kelas' => '7B',
                'student_group_id' => null,
                'created_by' => $this->admin->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Budi Santoso',
                'nis' => '5002',
                'gender' => 'L',
                'password' => Hash::make('5002'),
                'kelas' => '7A',
                'student_group_id' => null,
                'created_by' => $this->admin->id,
                'created_at' => now()->addMinute(),
                'updated_at' => now()->addMinute(),
            ],
            [
                'name' => 'Ahmad Fauzi',
                'nis' => '5003',
                'gender' => 'L',
                'password' => Hash::make('5003'),
                'kelas' => '7A',
                'student_group_id' => null,
                'created_by' => $this->admin->id,
                'created_at' => now()->addMinutes(2),
                'updated_at' => now()->addMinutes(2),
            ],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.student.index'));
        $response->assertStatus(200);
        // Auto-synced groups appear in stats and table sorted A-Z (7A: Ahmad Fauzi, Budi Santoso, then 7B: Zaki Pratama)
        $response->assertSeeInOrder(['Ahmad Fauzi', 'Budi Santoso', 'Zaki Pratama']);
        $response->assertDontSee('Tanpa Kelompok');

        $this->assertDatabaseHas('student_groups', ['name' => '7A', 'created_by' => $this->admin->id]);
        $this->assertDatabaseHas('student_groups', ['name' => '7B', 'created_by' => $this->admin->id]);
    }

    public function test_store_and_update_are_unique_per_institution_and_sync_student_kelas(): void
    {
        // Other institution creates VII-A first
        $otherGroupId = DB::table('student_groups')->insertGetId([
            'name' => 'VII-A',
            'created_by' => $this->otherAdmin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Unlinked student in admin's institution with kelas VII-A
        $studentId = DB::table('students')->insertGetId([
            'name' => 'Budi',
            'nis' => '2001',
            'password' => Hash::make('2001'),
            'kelas' => 'VII-A',
            'student_group_id' => null,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Same name must succeed in our own institution and auto-link Budi
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.student_group.store'), [
            'name' => '  VII-A  ',
        ]);
        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('success');

        $ownGroup = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'VII-A')
            ->firstOrFail();

        $this->assertEquals($ownGroup->id, DB::table('students')->where('id', $studentId)->value('student_group_id'));

        // Case-insensitive duplicate in same institution should fail validation
        $dupResponse = $this->actingAs($this->admin)->post(route('admin.student_group.store'), [
            'name' => 'vii-a',
        ]);
        $dupResponse->assertSessionHasErrors('name');

        // Create second group in other institution so we also test cross-institution name collision on update
        DB::table('student_groups')->insert([
            'name' => 'VII-A Unggulan',
            'created_by' => $this->otherAdmin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Rename our group to VII-A Unggulan (already used in other institution) and sync kelas
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.student_group.update', $ownGroup->id), [
            'name' => 'VII-A Unggulan',
            'sync_student_kelas' => '1',
        ]);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $this->assertEquals('VII-A Unggulan', $ownGroup->fresh()->name);
        $this->assertEquals('VII-A Unggulan', DB::table('students')->where('id', $studentId)->value('kelas'));

        // Cross-institution update/destroy should be blocked (404 via global scope or 403)
        $forbiddenUpdate = $this->actingAs($this->admin)->put(route('admin.student_group.update', $otherGroupId), [
            'name' => 'Hacked',
        ]);
        $this->assertTrue(in_array($forbiddenUpdate->getStatusCode(), [403, 404], true));
    }

    public function test_destroy_blocks_group_with_students_and_allows_empty_group(): void
    {
        $groupId = DB::table('student_groups')->insertGetId([
            'name' => 'IX-A',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentId = DB::table('students')->insertGetId([
            'name' => 'Citra',
            'nis' => '3001',
            'password' => Hash::make('3001'),
            'kelas' => 'IX-A',
            'student_group_id' => $groupId,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $blockedDestroy = $this->actingAs($this->admin)->delete(route('admin.student_group.destroy', $groupId));
        $blockedDestroy->assertSessionHas('error');
        $this->assertDatabaseHas('student_groups', ['id' => $groupId]);

        DB::table('students')->where('id', $studentId)->delete();

        $allowedDestroy = $this->actingAs($this->admin)->delete(route('admin.student_group.destroy', $groupId));
        $allowedDestroy->assertSessionHas('success');
        $this->assertDatabaseMissing('student_groups', ['id' => $groupId]);
    }

    public function test_student_store_and_import_auto_sync_kelas_and_student_group(): void
    {
        // 1. Creating student with kelas only auto-creates StudentGroup and sets student_group_id
        $res1 = $this->actingAs($this->admin)->post(route('admin.student.store'), [
            'name' => 'Dewi',
            'nis' => '4001',
            'password' => 'secret123',
            'kelas' => 'VII-C',
        ]);
        $res1->assertRedirect(route('admin.student.index'));

        $group7c = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'VII-C')
            ->first();
        $this->assertNotNull($group7c);
        $this->assertDatabaseHas('students', [
            'nis' => '4001',
            'kelas' => 'VII-C',
            'student_group_id' => $group7c->id,
        ]);

        // 2. Creating student with student_group_id only auto-fills kelas
        $res2 = $this->actingAs($this->admin)->post(route('admin.student.store'), [
            'name' => 'Eko',
            'nis' => '4002',
            'password' => 'secret123',
            'student_group_id' => $group7c->id,
            'kelas' => '',
        ]);
        $res2->assertRedirect(route('admin.student.index'));
        $this->assertDatabaseHas('students', [
            'nis' => '4002',
            'kelas' => 'VII-C',
            'student_group_id' => $group7c->id,
        ]);

        // 3. Operator running StudentsImport with kelas creates StudentGroup owned by institution
        $this->actingAs($this->operator);
        $importer = new StudentsImport(null);
        $importedModel = $importer->model([
            'nama_lengkap' => 'Fajar',
            'nis' => '4003',
            'kelas' => 'IX-B',
        ]);
        $this->assertNotNull($importedModel);
        $importedModel->save();

        $group9b = StudentGroup::withoutGlobalScope('created_by')
            ->where('created_by', $this->admin->id)
            ->where('name', 'IX-B')
            ->first();
        $this->assertNotNull($group9b);
        $this->assertEquals($this->admin->id, $importedModel->created_by);
        $this->assertEquals($group9b->id, $importedModel->student_group_id);
        $this->assertEquals('IX-B', $importedModel->kelas);

        // 4. StudentsImport ignores placeholder "-" in kelompok_opsional and links real kelas instead
        $importerPlaceholder = new StudentsImport(null);
        $importedWithDash = $importerPlaceholder->model([
            'nama_lengkap' => 'Gita',
            'nis' => '4004',
            'kelas' => 'VII-C',
            'kelompok_opsional' => '-',
        ]);
        $this->assertNotNull($importedWithDash);
        $importedWithDash->save();
        $this->assertEquals($group7c->id, $importedWithDash->student_group_id);
        $this->assertDatabaseMissing('student_groups', ['name' => '-', 'created_by' => $this->admin->id]);
    }

    public function test_placeholder_dash_group_students_are_recovered_to_matching_real_groups_and_dash_cleaned_up(): void
    {
        $viiAId = DB::table('student_groups')->insertGetId([
            'name' => 'VII-A',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ixAId = DB::table('student_groups')->insertGetId([
            'name' => 'IX A',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $dashGroupId = DB::table('student_groups')->insertGetId([
            'name' => '-',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Student stuck in "-" with "VII A" (space instead of hyphen) should match existing "VII-A"
        $s1Id = DB::table('students')->insertGetId([
            'name' => 'Hana',
            'nis' => '6001',
            'password' => Hash::make('6001'),
            'kelas' => 'VII A',
            'student_group_id' => $dashGroupId,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Student stuck in "-" with "IX A" should move to "IX A"
        $s2Id = DB::table('students')->insertGetId([
            'name' => 'Ilham',
            'nis' => '6002',
            'password' => Hash::make('6002'),
            'kelas' => 'IX A',
            'student_group_id' => $dashGroupId,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Student stuck in "-" with placeholder kelas "-" gets detached safely
        $s3Id = DB::table('students')->insertGetId([
            'name' => 'Joko',
            'nis' => '6003',
            'password' => Hash::make('6003'),
            'kelas' => '-',
            'student_group_id' => $dashGroupId,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.student_group.index'));
        $response->assertStatus(200);

        $this->assertEquals($viiAId, DB::table('students')->where('id', $s1Id)->value('student_group_id'));
        $this->assertEquals('VII-A', DB::table('students')->where('id', $s1Id)->value('kelas'));
        $this->assertEquals($ixAId, DB::table('students')->where('id', $s2Id)->value('student_group_id'));
        $this->assertNull(DB::table('students')->where('id', $s3Id)->value('student_group_id'));
        $this->assertNull(DB::table('students')->where('id', $s3Id)->value('kelas'));
        $this->assertDatabaseMissing('student_groups', ['id' => $dashGroupId]);

        // Creating "-" manually is also rejected
        $badCreate = $this->actingAs($this->admin)->post(route('admin.student_group.store'), ['name' => '-']);
        $badCreate->assertSessionHasErrors('name');
    }

    public function test_student_reset_password_and_bulk_actions_enforce_ownership(): void
    {
        $user1Id = DB::table('users')->insertGetId([
            'name' => 'Siswa User 1',
            'email' => '7001',
            'password' => Hash::make('oldpass1'),
            'role' => 'peserta_ujian',
            'status' => 'active',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $s1Id = DB::table('students')->insertGetId([
            'name' => 'Siswa Bulk 1',
            'nis' => '7001',
            'password' => Hash::make('oldpass1'),
            'password_text' => 'oldpass1',
            'kelas' => 'VII-A',
            'user_id' => $user1Id,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $s2Id = DB::table('students')->insertGetId([
            'name' => 'Siswa Bulk 2',
            'nis' => '7002',
            'password' => Hash::make('oldpass2'),
            'password_text' => 'oldpass2',
            'kelas' => 'VII-A',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherStudentId = DB::table('students')->insertGetId([
            'name' => 'Siswa Sekolah Lain',
            'nis' => '9999',
            'password' => Hash::make('keepme'),
            'password_text' => 'keepme',
            'kelas' => 'VII-A',
            'created_by' => $this->otherAdmin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Index renders bulk bar & reset button
        $this->actingAs($this->admin)
            ->get(route('admin.student.index'))
            ->assertStatus(200)
            ->assertSee('Reset Password (12345678)')
            ->assertSee('Hapus Terpilih');

        // Cross-institution bulk reset fails validation
        $this->actingAs($this->admin)
            ->post(route('admin.student.bulk_reset_password'), [
                'ids' => [$s1Id, $otherStudentId],
            ])
            ->assertSessionHasErrors('ids.1');

        // Single reset password updates both student and linked user + password_text
        $this->actingAs($this->admin)
            ->post(route('admin.student.reset_password', $s1Id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals('12345678', DB::table('students')->where('id', $s1Id)->value('password_text'));
        $this->assertTrue(Hash::check('12345678', DB::table('students')->where('id', $s1Id)->value('password')));
        $this->assertTrue(Hash::check('12345678', DB::table('users')->where('id', $user1Id)->value('password')));

        // Bulk reset password
        $this->actingAs($this->admin)
            ->post(route('admin.student.bulk_reset_password'), [
                'ids' => [$s1Id, $s2Id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('12345678', DB::table('students')->where('id', $s2Id)->value('password')));

        // Bulk destroy deletes selected students and linked user accounts
        $this->actingAs($this->admin)
            ->post(route('admin.student.bulk_destroy'), [
                'ids' => [$s1Id, $s2Id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('students', ['id' => $s1Id]);
        $this->assertDatabaseMissing('students', ['id' => $s2Id]);
        $this->assertDatabaseMissing('users', ['id' => $user1Id]);
        $this->assertDatabaseHas('students', ['id' => $otherStudentId]);
    }

    public function test_student_group_and_student_export_pdf_render_f4_report_with_scope_and_filters(): void
    {
        $groupId = DB::table('student_groups')->insertGetId([
            'name' => 'VIII-A',
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('students')->insert([
            [
                'name' => 'Siswa F4 Putra',
                'nis' => '8001',
                'gender' => 'L',
                'password' => Hash::make('8001'),
                'kelas' => 'VIII-A',
                'student_group_id' => $groupId,
                'created_by' => $this->admin->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Siswa F4 Putri',
                'nis' => '8002',
                'gender' => 'P',
                'password' => Hash::make('8002'),
                'kelas' => 'VIII-A',
                'student_group_id' => $groupId,
                'created_by' => $this->admin->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Siswa Sekolah B PDF',
                'nis' => '9001',
                'gender' => 'L',
                'password' => Hash::make('9001'),
                'kelas' => 'VIII-A',
                'student_group_id' => null,
                'created_by' => $this->otherAdmin->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $groupPdf = $this->actingAs($this->admin)->get(route('admin.student_group.export_pdf'));
        $groupPdf->assertStatus(200);
        $groupPdf->assertSee('215mm 330mm portrait', false);
        $groupPdf->assertSee('REKAPITULASI DATA KELOMPOK PESERTA (ROMBEL)');
        $groupPdf->assertSee('VIII-A');
        $groupPdf->assertSee('SMPN A');

        $studentPdf = $this->actingAs($this->admin)->get(route('admin.student.export_pdf', [
            'student_group_id' => $groupId,
        ]));
        $studentPdf->assertStatus(200);
        $studentPdf->assertSee('215mm 330mm portrait', false);
        $studentPdf->assertSee('DAFTAR DATA PESERTA UJIAN');
        $studentPdf->assertSee('Siswa F4 Putra');
        $studentPdf->assertSee('Siswa F4 Putri');
        $studentPdf->assertDontSee('Siswa Sekolah B PDF');
    }
}
