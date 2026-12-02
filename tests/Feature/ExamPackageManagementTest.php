<?php

namespace Tests\Feature;

use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\Institution;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExamPackageManagementTest extends TestCase
{
    protected User $adminA;
    protected User $adminB;
    protected User $pengajarA;
    protected Subject $subjectBiologi;
    protected Subject $subjectMatematika;
    protected Subject $subjectFisikaB;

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
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('question_tag', function (Blueprint $table) {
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

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('exam_package_id')->nullable();
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->integer('duration')->default(60);
            $table->integer('kkm')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_score')->default(true);
            $table->string('token')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $this->adminA = User::create([
            'name' => 'Admin A',
            'email' => 'admina@test.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->adminA->id,
            'name' => 'Sekolah A',
            'subdomain' => 'sekolaha',
        ]);

        $this->adminB = User::create([
            'name' => 'Admin B',
            'email' => 'adminb@test.id',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        Institution::create([
            'user_id' => $this->adminB->id,
            'name' => 'Sekolah B',
            'subdomain' => 'sekolahb',
        ]);

        $this->pengajarA = User::create([
            'name' => 'Guru Biologi',
            'email' => 'guru@test.id',
            'password' => Hash::make('password'),
            'role' => 'pengajar',
            'status' => 'active',
            'created_by' => $this->adminA->id,
        ]);

        $this->subjectMatematika = Subject::create([
            'code' => 'MTK',
            'name' => 'Matematika',
            'created_by' => $this->adminA->id,
        ]);

        $this->subjectBiologi = Subject::create([
            'code' => 'BIO',
            'name' => 'Biologi',
            'created_by' => $this->adminA->id,
        ]);

        $this->subjectFisikaB = Subject::create([
            'code' => 'FIS',
            'name' => 'Fisika',
            'created_by' => $this->adminB->id,
        ]);

        $this->pengajarA->subjects()->attach($this->subjectBiologi->id);
    }

    public function test_index_supports_subject_sorting_filtering_search_and_per_page(): void
    {
        $pkgMtk = ExamPackage::create([
            'subject_id' => $this->subjectMatematika->id,
            'name' => 'Paket MTK 1',
            'code' => 'MTK-01',
            'created_by' => $this->adminA->id,
        ]);
        $pkgBio = ExamPackage::create([
            'subject_id' => $this->subjectBiologi->id,
            'name' => 'Paket BIO 1',
            'code' => 'BIO-01',
            'created_by' => $this->adminA->id,
        ]);

        Question::create([
            'subject_id' => $this->subjectBiologi->id,
            'content' => 'Soal Biologi 1',
            'type' => 'multiple_choice',
            'difficulty' => 'easy',
            'created_by' => $this->adminA->id,
        ]);

        // Default sort: subject_asc (Biologi before Matematika)
        $response = $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_package.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['Paket BIO 1', 'Paket MTK 1']);
        $response->assertSee('Filter Mapel');
        $response->assertSee('Urutkan Data');
        $response->assertSee('20 Data');

        // Reverse sort: subject_desc (Matematika before Biologi)
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_package.index', ['sort' => 'subject_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Paket MTK 1', 'Paket BIO 1']);

        // Filter by subject_id & search by code
        $filtered = $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_package.index', [
                'subject_id' => $this->subjectMatematika->id,
                'search' => 'MTK-01',
                'per_page' => 20,
            ]));

        $filtered->assertOk()
            ->assertSee('Paket MTK 1')
            ->assertDontSee('Paket BIO 1');

        // Other tenant package not leaked
        ExamPackage::create([
            'subject_id' => $this->subjectFisikaB->id,
            'name' => 'Paket Sekolah Lain',
            'created_by' => $this->adminB->id,
        ]);
        $this->actingAs($this->adminA, 'web')
            ->get(route('admin.exam_package.index'))
            ->assertDontSee('Paket Sekolah Lain');
    }

    public function test_assign_preserves_filtered_out_questions_and_rejects_foreign_subject_questions(): void
    {
        $package = ExamPackage::create([
            'subject_id' => $this->subjectBiologi->id,
            'name' => 'Paket Biologi',
            'created_by' => $this->adminA->id,
        ]);

        $bioQ1 = Question::create([
            'subject_id' => $this->subjectBiologi->id,
            'content' => 'Soal Sel',
            'type' => 'multiple_choice',
            'difficulty' => 'easy',
            'created_by' => $this->adminA->id,
        ]);
        $bioQ2 = Question::create([
            'subject_id' => $this->subjectBiologi->id,
            'content' => 'Soal Genetika',
            'type' => 'essay',
            'difficulty' => 'medium',
            'created_by' => $this->adminA->id,
        ]);
        $mtkQ = Question::create([
            'subject_id' => $this->subjectMatematika->id,
            'content' => 'Soal Aljabar',
            'type' => 'multiple_choice',
            'difficulty' => 'easy',
            'created_by' => $this->adminA->id,
        ]);

        // Initially bioQ1 is already in the package
        $package->questions()->attach($bioQ1->id);

        // User filters view to only show bioQ2, selects bioQ2, and also attempts to inject mtkQ
        $this->actingAs($this->adminA, 'web')
            ->post(route('admin.exam_package.assign', $package->id), [
                'has_visible_scope' => 1,
                'visible_question_ids' => [$bioQ2->id],
                'questions' => [$bioQ2->id, $mtkQ->id],
            ])->assertRedirect();

        $attachedIds = $package->fresh()->questions()->pluck('questions.id')->all();
        $this->assertContains($bioQ1->id, $attachedIds);
        $this->assertContains($bioQ2->id, $attachedIds);
        $this->assertNotContains($mtkQ->id, $attachedIds);

        // Changing package subject_id detaches previous subject questions
        $this->actingAs($this->adminA, 'web')
            ->put(route('admin.exam_package.update', $package->id), [
                'name' => 'Paket Dialihkan',
                'code' => 'NEW-01',
                'subject_id' => $this->subjectMatematika->id,
            ])->assertRedirect(route('admin.exam_package.index'));

        $this->assertCount(0, $package->fresh()->questions()->get());
    }

    public function test_destroy_blocks_package_in_active_exam_session_and_pengajar_uses_pengajar_routes(): void
    {
        $package = ExamPackage::create([
            'subject_id' => $this->subjectBiologi->id,
            'name' => 'Paket Dipakai Ujian',
            'created_by' => $this->adminA->id,
        ]);

        Question::create([
            'subject_id' => $this->subjectBiologi->id,
            'content' => 'Soal Sync Guru',
            'type' => 'multiple_choice',
            'difficulty' => 'easy',
            'created_by' => $this->adminA->id,
        ]);

        // Pengajar views index & sync_all works on pengajar route
        $indexResp = $this->actingAs($this->pengajarA, 'web')
            ->get(route('pengajar.exam_package.index'));
        $indexResp->assertOk()
            ->assertSee(route('pengajar.exam_package.sync_all', $package->id), false)
            ->assertDontSee('admin/exam_package', false);

        $this->actingAs($this->pengajarA, 'web')
            ->post(route('pengajar.exam_package.sync_all', $package->id))
            ->assertRedirect();
        $this->assertCount(1, $package->fresh()->questions()->get());

        // Cross-tenant admin cannot create package for Admin A's subject
        $this->actingAs($this->adminB, 'web')
            ->post(route('admin.exam_package.store'), [
                'name' => 'Ilegal',
                'subject_id' => $this->subjectBiologi->id,
            ])->assertSessionHas('error');

        // Package used in exam session cannot be deleted
        ExamSession::create([
            'title' => 'UAS Biologi',
            'subject_id' => $this->subjectBiologi->id,
            'exam_package_id' => $package->id,
            'created_by' => $this->adminA->id,
        ]);

        $this->actingAs($this->adminA, 'web')
            ->delete(route('admin.exam_package.destroy', $package->id))
            ->assertRedirect(route('admin.exam_package.index'))
            ->assertSessionHas('error');

        $this->assertNotNull(ExamPackage::find($package->id));
    }
}
