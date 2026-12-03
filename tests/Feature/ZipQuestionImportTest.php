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

    public function test_english_and_sundanese_docx_import_preserve_sentences_and_regional_headers(): void
    {
        // 1. English Exam (.docx) with sentences starting with A..E and numbers, True/False grid, and PART II ESSAY
        $enWord = new \PhpOffice\PhpWord\PhpWord();
        $enSection = $enWord->addSection();
        $enSection->addText('PART I: MULTIPLE CHOICE');
        $enSection->addText('Read the passage carefully!');
        $enSection->addText('A boy walked to school with his friends.');
        $enSection->addText('20 students joined the English club yesterday.');
        $enSection->addText('1. Who walked to school?');
        $enSection->addText('A. A boy');
        $enSection->addText('B. A teacher');
        $enSection->addText('Answer: A');

        $enSection->addText('2. Decide whether the statements are True or False:');
        $enGrid = $enSection->addTable();
        $enGrid->addRow();
        $enGrid->addCell(5000)->addText('Statement');
        $enGrid->addCell(1500)->addText('True');
        $enGrid->addCell(1500)->addText('False');
        $enGrid->addRow();
        $enGrid->addCell(5000)->addText('20 students joined the club.');
        $enGrid->addCell(1500)->addText('v');
        $enGrid->addCell(1500)->addText('');
        $enGrid->addRow();
        $enGrid->addCell(5000)->addText('A boy stayed home.');
        $enGrid->addCell(1500)->addText('');
        $enGrid->addCell(1500)->addText('v');

        $enSection->addText('PART II: ESSAY');
        $enSection->addText('3. Summarize the story in two sentences!');

        $enDocx = tempnam(sys_get_temp_dir(), 'test_en_') . '.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($enWord, 'Word2007')->save($enDocx);

        // 2. Sundanese Exam (.docx) with diacritics, BAGÉAN headers, Leres/Salah grid, and ESEY
        $suWord = new \PhpOffice\PhpWord\PhpWord();
        $suSection = $suWord->addSection();
        $suSection->addText('BAGÉAN I: PILIHAN GANDA');
        $suSection->addText('Pék baca wacana di handap!');
        $suSection->addText('Dina hiji dinten, Bapa guru angkat ka sakola.');
        $suSection->addText('12 murid ngiring kagiatan diajar.');
        $suSection->addText('1. Saha anu angkat ka sakola?');
        $suSection->addText('A. Bapa guru');
        $suSection->addText('B. Patani');
        $suSection->addText('Konci: A');

        $suSection->addText('BAGÉAN II: LERES ATAWA SALAH');
        $suSection->addText('2. Tangtukeun kalimah ieu leres atawa salah:');
        $suGrid = $suSection->addTable();
        $suGrid->addRow();
        $suGrid->addCell(5000)->addText('Kalimah');
        $suGrid->addCell(1500)->addText('Leres');
        $suGrid->addCell(1500)->addText('Salah');
        $suGrid->addRow();
        $suGrid->addCell(5000)->addText('Dina wacana aya 12 murid.');
        $suGrid->addCell(1500)->addText('L');
        $suGrid->addCell(1500)->addText('');
        $suGrid->addRow();
        $suGrid->addCell(5000)->addText('Bapa guru indit ka pasar.');
        $suGrid->addCell(1500)->addText('');
        $suGrid->addCell(1500)->addText('S');

        $suSection->addText('BAGÉAN III: ESEY');
        $suSection->addText('3. Jelaskeun amanat tina carita éta!');

        $suDocx = tempnam(sys_get_temp_dir(), 'test_su_') . '.docx';
        \PhpOffice\PhpWord\IOFactory::createWriter($suWord, 'Word2007')->save($suDocx);

        $tempZip = tempnam(sys_get_temp_dir(), 'test_lang_zip_') . '.zip';
        $zip = new \ZipArchive();
        $zip->open($tempZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFile($enDocx, '01_english.docx');
        $zip->addFile($suDocx, '02_sunda.docx');
        $zip->close();

        try {
            $uploaded = new UploadedFile($tempZip, 'bahasa_zip.zip', 'application/zip', null, true);

            $response = $this->actingAs($this->admin, 'web')
                ->post(route('admin.question.import'), [
                    'subject_id' => $this->subject->id,
                    'file' => $uploaded,
                ]);

            $response->assertRedirect(route('admin.question.index', ['subject_id' => $this->subject->id]));
            $response->assertSessionHas('success');
            $this->assertEmpty(session('error_list', []), 'Unexpected import errors: ' . json_encode(session('error_list')));

            $questions = Question::with(['options', 'readingText'])->orderBy('id')->get();
            $this->assertCount(6, $questions);

            // English assertions: A boy / 20 students stayed in readingText, NOT fake options/Q20
            $this->assertEquals('multiple_choice', $questions[0]->type);
            $this->assertNotNull($questions[0]->readingText);
            $this->assertStringContainsString('A boy walked to school', $questions[0]->readingText->content);
            $this->assertStringContainsString('20 students joined', $questions[0]->readingText->content);
            $this->assertCount(2, $questions[0]->options);
            $this->assertTrue((bool) $questions[0]->options[0]->is_correct);

            $this->assertEquals('boolean_grid', $questions[1]->type);
            $this->assertTrue((bool) $questions[1]->options[0]->is_correct);
            $this->assertFalse((bool) $questions[1]->options[1]->is_correct);

            $this->assertEquals('essay', $questions[2]->type);

            // Sundanese assertions: Dina hiji dinten / Bapa guru / 12 murid preserved intact
            $this->assertEquals('multiple_choice', $questions[3]->type);
            $this->assertNotNull($questions[3]->readingText);
            $this->assertStringContainsString('Dina hiji dinten, Bapa guru', $questions[3]->readingText->content);
            $this->assertStringContainsString('12 murid ngiring', $questions[3]->readingText->content);
            $this->assertCount(2, $questions[3]->options);

            $this->assertEquals('boolean_grid', $questions[4]->type);
            $this->assertTrue((bool) $questions[4]->options[0]->is_correct);
            $this->assertFalse((bool) $questions[4]->options[1]->is_correct);

            $this->assertEquals('essay', $questions[5]->type);
            $this->assertStringContainsString('éta', $questions[5]->content);
        } finally {
            @unlink($enDocx);
            @unlink($suDocx);
            @unlink($tempZip);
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
