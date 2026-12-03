<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ZipQuestionImportTest extends TestCase
{
    protected User $admin;
    protected User $operator;
    protected Subject $subject;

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

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->integer('kkm')->default(75);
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

        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
            $table->string('title')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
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

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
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

        $this->admin = User::create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@zip.test',
            'password' => Hash::make('password'),
            'role' => 'admin_lembaga',
            'status' => 'active',
        ]);

        $this->operator = User::create([
            'name' => 'Operator Sekolah',
            'email' => 'operator@zip.test',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $this->subject = Subject::create([
            'code' => 'INF',
            'name' => 'Informatika',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_operator_can_import_zip_containing_docx_with_multiple_question_types(): void
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();

        $section->addText('BAGIAN A. PILIHAN GANDA');
        $section->addText('1. Ibu kota Indonesia adalah?');
        $section->addText('A. Bandung');
        $section->addText('B. Jakarta');
        $section->addText('C. Surabaya');

        $section->addText('2. Tentukan benar atau salah pernyataan berikut!');
        $grid = $section->addTable();
        $grid->addRow();
        $grid->addCell(1000)->addText('No');
        $grid->addCell(4000)->addText('Pernyataan');
        $grid->addCell(1500)->addText('Benar');
        $grid->addCell(1500)->addText('Salah');
        $grid->addRow();
        $grid->addCell(1000)->addText('1');
        $grid->addCell(4000)->addText('Air mendidih pada 100C');
        $grid->addCell(1500)->addText('');
        $grid->addCell(1500)->addText('');
        $grid->addRow();
        $grid->addCell(1000)->addText('2');
        $grid->addCell(4000)->addText('Matahari terbit dari barat');
        $grid->addCell(1500)->addText('');
        $grid->addCell(1500)->addText('');

        $section->addText('3. Jodohkan negara dan ibu kotanya!');
        $match = $section->addTable();
        $match->addRow();
        $match->addCell(4000)->addText('Premis');
        $match->addCell(4000)->addText('Pasangan');
        $match->addRow();
        $match->addCell(4000)->addText('Jepang');
        $match->addCell(4000)->addText('Tokyo');
        $match->addRow();
        $match->addCell(4000)->addText('Prancis');
        $match->addCell(4000)->addText('Paris');

        $section->addText('BAGIAN D. ESSAY / URAIAN');
        $section->addText('4. Jelaskan dua manfaat utama algoritma:');
        $section->addText('a. Efisiensi waktu');
        $section->addText('b. Kejelasan alur kerja');
        $section->addText('5. Berikan contoh penerapan logika percabangan!');
        $section->addText('Kunci: Uraian');

        $section->addText('C. Kunci Jawaban');
        $keyTable = $section->addTable();
        $keyTable->addRow();
        $keyTable->addCell(1000)->addText('No');
        $keyTable->addCell(3000)->addText('Kunci');
        $keyTable->addCell(4000)->addText('Pembahasan Singkat');
        $keyTable->addRow();
        $keyTable->addCell(1000)->addText('1');
        $keyTable->addCell(3000)->addText('B');
        $keyTable->addCell(4000)->addText('Jakarta adalah ibu kota.');
        $keyTable->addRow();
        $keyTable->addCell(1000)->addText('2');
        $keyTable->addCell(3000)->addText('B – S');
        $keyTable->addCell(4000)->addText('Pernyataan 1 benar, 2 salah.');
        $keyTable->addRow();
        $keyTable->addCell(1000)->addText('4');
        $keyTable->addCell(3000)->addText('ESSAY');
        $keyTable->addCell(4000)->addText('Penilaian rubrik uraian.');

        $tempDocx = tempnam(sys_get_temp_dir(), 'test_docx_') . '.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tempDocx);

        $tempZip = tempnam(sys_get_temp_dir(), 'test_zip_') . '.zip';
        $zip = new \ZipArchive();
        $zip->open($tempZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFile($tempDocx, 'soal_paket_1.docx');
        $zip->addFromString('__MACOSX/._soal_paket_1.docx', 'junk');
        $zip->addFromString('~$soal_paket_1.docx', 'lock');
        $zip->addFromString('../evil.php', '<?php echo 1;');
        $zip->close();

        try {
            $uploaded = new UploadedFile($tempZip, 'bank_soal.zip', 'application/zip', null, true);

            $response = $this->actingAs($this->operator, 'web')
                ->post(route('admin.question.import'), [
                    'subject_id' => $this->subject->id,
                    'file' => $uploaded,
                ]);

            $response->assertRedirect(route('admin.question.index', ['subject_id' => $this->subject->id]));
            $response->assertSessionHas('success');

            $questions = Question::with('options')->orderBy('id')->get();
            $this->assertCount(5, $questions);
            $this->assertEquals('multiple_choice', $questions[0]->type);
            $this->assertTrue((bool) $questions[0]->options[1]->is_correct);
            $this->assertEquals('boolean_grid', $questions[1]->type);
            $this->assertTrue((bool) $questions[1]->options[0]->is_correct);
            $this->assertFalse((bool) $questions[1]->options[1]->is_correct);
            $this->assertEquals('matching', $questions[2]->type);
            $this->assertEquals('Tokyo', $questions[2]->options[0]->match_content);
            $this->assertEquals('essay', $questions[3]->type);
            $this->assertStringContainsString('Efisiensi waktu', $questions[3]->content);
            $this->assertCount(0, $questions[3]->options);
            $this->assertEquals('essay', $questions[4]->type);
            $this->assertEquals($this->admin->id, $questions[0]->created_by);
        } finally {
            @unlink($tempDocx);
            @unlink($tempZip);
        }
    }

    public function test_standalone_docx_import_detects_essay_by_marker_without_importing_instructions(): void
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();

        $section->addText('ATURAN PENULISAN:');
        $section->addText('1. Aturan penulisan jangan diimport.');
        $section->addText('2. Opsi ditulis A sampai E.');

        $section->addText('BAGIAN I: PILIHAN GANDA');
        $section->addText('1. Berapa hasil 1 + 1?');
        $section->addText('A. 1');
        $section->addText('B. 2');
        $section->addText('Kunci: B');

        $section->addText('2. Jelaskan cara kerja CPU komputer!');
        $section->addText('Tipe: Essay');
        $section->addText('Tingkat: Sedang');

        $tempDocx = tempnam(sys_get_temp_dir(), 'test_standalone_essay_') . '.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($tempDocx);

        try {
            $uploaded = new UploadedFile($tempDocx, 'soal_essay.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

            $response = $this->actingAs($this->admin, 'web')
                ->post(route('admin.question.import'), [
                    'subject_id' => $this->subject->id,
                    'file' => $uploaded,
                ]);

            $response->assertRedirect(route('admin.question.index', ['subject_id' => $this->subject->id]));
            $response->assertSessionHas('success');

            $questions = Question::orderBy('id')->get();
            $this->assertCount(2, $questions);
            $this->assertEquals('multiple_choice', $questions[0]->type);
            $this->assertEquals('essay', $questions[1]->type);
            $this->assertEquals('medium', $questions[1]->difficulty);
            $this->assertStringContainsString('CPU komputer', $questions[1]->content);
        } finally {
            @unlink($tempDocx);
        }
    }

    public function test_question_index_page_displays_zip_import_button_and_modal(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.question.index'));

        $response->assertStatus(200);
        $response->assertSee('Import ZIP');
        $response->assertSee('data-import-mode="zip"', false);
        $response->assertSee('Khusus Arsip ZIP (.zip)');
        $response->assertSee('accept=".xlsx, .xls, .csv, .docx, .zip"', false);
        $response->assertSee(route('admin.question.import'), false);
    }
}
