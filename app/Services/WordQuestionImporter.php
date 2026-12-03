<?php

namespace App\Services;

use PhpOffice\PhpWord\IOFactory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ReadingText;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class WordQuestionImporter
{
    protected int $subjectId;
    protected array $errors = [];
    protected array $answerMap = [];
    protected array $listCounters = [];

    /**
     * Format form/sistem:
     * A = 0, B = 1, C = 2, D = 3, E = 4
     */
    protected array $letterIndexMap = [
        'A' => 0,
        'B' => 1,
        'C' => 2,
        'D' => 3,
        'E' => 4,
    ];

    public function __construct($subjectId)
    {
        $this->subjectId = (int) $subjectId;
    }

    public function import($filePath): array
    {
        $this->errors = [];
        $this->answerMap = [];
        $this->listCounters = [];

        // Sanitize unsupported images (EMF, WMF, TIFF) in docx ZIP before loading
        $this->sanitizeDocxImages($filePath);

        $phpWord = IOFactory::load($filePath);
        $rawLines = [];
        $reachedAppendix = false;

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
                    if ($this->isAnswerKeyTable($element)) {
                        $this->parseAnswerKeyTable($element);
                        continue;
                    }

                    if ($reachedAppendix || $this->isHeaderMetadataTable($element)) {
                        continue;
                    }

                    if ($this->isEnterpriseTable($element)) {
                        $this->convertEnterpriseTableToLines($element, $rawLines);
                        continue;
                    }

                    if ($this->isBooleanGridTable($element)) {
                        $this->convertGridTableToLines($element, $rawLines);
                        continue;
                    }

                    if ($this->isMatchingTable($element)) {
                        $this->convertMatchingTableToLines($element, $rawLines);
                        continue;
                    }
                }

                if ($reachedAppendix) {
                    continue;
                }

                $html = $this->extractHtmlFromElement($element);
                $plain = $this->cleanText($html);
                if (preg_match('/^(?:LAMPIRAN\s+UNTUK\s+GURU|(?:TABEL\s+)?(?:KUNCI|KONCI)\s+JAWABAN|ANSWER\s+KEY|KEY\s+ANSWER|PEDOMAN\s+(?:PENILAIAN|PANGAJEN|PENSKORAN)|SCORING\s+RUBRIC|[A-Z]\.\s*KISI-?KISI|[A-Z]\.\s*(?:KUNCI|KONCI)\s+JAWABAN)/iu', $plain)) {
                    $reachedAppendix = true;
                    continue;
                }

                $this->pushHtmlAsLines($html, $rawLines);
            }
        }

        $questions = [];
        $currentQuestion = null;
        $pendingReading = '';
        $inGeneralInstructions = false;
        $currentSectionType = null;

        foreach ($rawLines as $i => $line) {
            $line = trim((string) $line);
            $cleanLine = $this->cleanText($line);
            $hasImage = $this->containsImage($line);
            $nextCleanLine = $this->getNextCleanLine($rawLines, $i);

            if ($cleanLine === '' && !$hasImage) {
                continue;
            }

            if (!$hasImage && preg_match('/^(?:PETUNJUK\s+UMUM|ATURAN\s+PENULISAN|GENERAL\s+INSTRUCTIONS?|PITUDUH\s+UMUM)/iu', $cleanLine)) {
                $inGeneralInstructions = true;
                continue;
            }

            if (!$hasImage && $this->detectSectionType($cleanLine, $detectedSection)) {
                $inGeneralInstructions = false;
                $currentSectionType = $detectedSection;
                continue;
            }

            if ($inGeneralInstructions) {
                if (preg_match('/^(?:BAGIAN\s|BAG[EÉ]AN\s|PART\s|SECTION\s|SOAL\s|PILIHAN\s+GANDA|MULTIPLE\s+CHOICE|ESSAY|ESAI|ESEY|URAIAN|MENJODOHKAN|NGAJODOHKEUN|NGAGAND[EÉ]NGKEUN|MATCHING|BENAR\s*(?:\/|ATAU)\s*SALAH|LERES\s*(?:\/|ATAWA)\s*SALAH|TRUE\s*(?:\/|OR)\s*FALSE)/iu', $cleanLine)) {
                    $inGeneralInstructions = false;
                } else {
                    continue;
                }
            }

            // Deteksi baris tabel markdown kunci jawaban di teks biasa: "| 1 | A | B, C | L2/Sedang |"
            if (!$hasImage && preg_match('/^\|\s*(\d+)\s*\|\s*([A-Za-z\s,]+(?:,[A-Za-z\s,]+)*)\s*\|/iu', $cleanLine, $tableMatches)) {
                $number = (int) $tableMatches[1];
                $answerText = trim($tableMatches[2]);
                
                // Cegah match pada header tabel "| No | Kunci |"
                if ($number > 0 && !in_array(strtoupper($answerText), ['KUNCI', 'KONCI', 'KEY', 'ANSWER'], true)) {
                    $this->answerMap[$number] = [
                        'answer' => $this->normalizeAnswer($answerText),
                        'difficulty' => 'easy', // default
                    ];
                    continue;
                }
            }

            if (!$hasImage && $this->shouldSkipLine($cleanLine)) {
                continue;
            }

            if (preg_match('/^(?:(?:TABEL\s+)?(?:KUNCI|KONCI)\s+JAWABAN|ANSWER\s+KEY|KEY\s+ANSWER)/iu', $cleanLine)) {
                break;
            }

            /*
             * Deteksi nomor soal.
             * Support:
             * 1. Soal
             * 1) Soal
             * (1) Soal
             * Wajib memakai titik/kurung agar angka di awal kalimat Bahasa Inggris/Sunda
             * (misal "20 students...", "12 dinten...") tidak terbaca sebagai nomor soal.
             */
            if (preg_match('/^(?:\(\s*(\d{1,3})\s*\)|(\d{1,3})[\.\)])\s*(.*)/u', $cleanLine, $questionMatches)) {
                $number = (int) ($questionMatches[1] ?: $questionMatches[2]);

                /*
                 * Pengaman agar angka aneh dari dokumen/gambar/style Word
                 * tidak dianggap sebagai nomor soal.
                 * Juga pastikan nomor soal berurutan atau masuk akal.
                 */
                if ($number > 100 || ($currentQuestion && $number < $currentQuestion['number'] && $number < 10)) {
                    if ($currentQuestion) {
                        if (empty($currentQuestion['options'])) {
                            $currentQuestion['content'] = $this->appendHtml($currentQuestion['content'], $line);
                        } else {
                            $lastOptionKey = array_key_last($currentQuestion['options']);

                            if ($lastOptionKey !== null) {
                                $currentQuestion['options'][$lastOptionKey]['content'] = $this->appendHtml(
                                    $currentQuestion['options'][$lastOptionKey]['content'],
                                    $line
                                );
                            }
                        }
                    } else {
                        $pendingReading = $this->appendHtml($pendingReading, $line);
                    }

                    continue;
                }

                if ($currentQuestion) {
                    $questions[] = $currentQuestion;
                }

                $content = preg_replace('/^(\s*<[^>]*>\s*)*(?:\(\s*\d{1,3}\s*\)|\d{1,3}[\.\)])\s*/iu', '', $line);
                $splitData = $this->splitQuestionAndInlineOptions($content);

                $answerData = $this->answerMap[$number] ?? [];
                $answer = $answerData['answer'] ?? '';
                if ($answer === '' && $currentSectionType === 'essay' && empty($splitData['options'])) {
                    $answer = 'ESSAY';
                }

                $currentQuestion = [
                    'number' => $number,
                    'reading' => $pendingReading,
                    'content' => $splitData['content'],
                    'options' => $splitData['options'],
                    'answer' => $answer,
                    'difficulty' => $answerData['difficulty'] ?? 'easy',
                    'type' => $this->detectQuestionType($answer),
                    'section_type' => $currentSectionType,
                ];

                $pendingReading = '';
                continue;
            }

            /*
             * Deteksi opsi:
             * A. Jawaban, A) Jawaban, (A) Jawaban, [ ] A. Jawaban, A: Jawaban
             * Delimiter (., ), :) wajib ada agar kalimat Bahasa Inggris / Sunda yang
             * diawali huruf A-E (misal "A boy...", "Dina hiji...", "Bapa...") tidak terbaca opsi.
             */
            if ($currentQuestion && ($currentQuestion['type'] ?? '') !== 'essay' && preg_match('/^(?:[\x{2610}\x{2611}\x{25A1}\x{25A0}]\s*|\[\s*[xXvV✓✔]?\s*\]\s*)?(?:\(\s*([A-Ea-e])\s*\)|([A-Ea-e])\s*[\.\):])\s*(.*)/iu', $cleanLine, $optionMatches)) {
                $inlineOptions = $this->extractInlineOptions($line);

                if (count($inlineOptions) >= 2) {
                    foreach ($inlineOptions as $optionIndex => $optionData) {
                        $currentQuestion['options'][$optionIndex] = $optionData;
                    }

                    continue;
                }

                $letter = strtoupper($optionMatches[1] ?: $optionMatches[2]);
                $optionIndex = $this->letterToIndex($letter);
                $optionContent = preg_replace('/^(\s*<[^>]*>\s*)*(?:[\x{2610}\x{2611}\x{25A1}\x{25A0}]\s*|\[\s*[xXvV✓✔]?\s*\]\s*)?(?:\(\s*[A-Ea-e]\s*\)|[A-Ea-e]\s*[\.\):])\s*/iu', '', $line);

                $currentQuestion['options'][$optionIndex] = [
                    'content' => $optionContent,
                ];

                continue;
            }

            /*
             * Support opsi dari bullet/list Word.
             */
            if ($currentQuestion && ($currentQuestion['type'] ?? '') !== 'essay' && !$hasImage && preg_match('/^\[LIST_ITEM_MARKER\]\s*(.*)/iu', $cleanLine)) {
                $optionIndex = count($currentQuestion['options']);

                if ($optionIndex <= 4) {
                    $optionContent = preg_replace('/^(\s*<[^>]*>\s*)*\[LIST_ITEM_MARKER\]\s*/iu', '', $line);

                    $currentQuestion['options'][$optionIndex] = [
                        'content' => $optionContent,
                    ];

                    continue;
                }
            }

            if ($currentQuestion && preg_match('/^\[MATCH_PAIR\]\s*(.*?)\s*\[MATCH_SEP\]\s*(.*)$/su', $line, $matchPair)) {
                $currentQuestion['type'] = 'matching';
                $currentQuestion['answer'] = 'MATCHING';
                $currentQuestion['options'][] = [
                    'left' => trim($matchPair[1]),
                    'right' => trim($matchPair[2]),
                ];
                continue;
            }

            if ($currentQuestion && !$hasImage && preg_match('/^(?:Kunci|Konci|Jawaban|Answer|Key):\s*(.*)/iu', $cleanLine, $answerMatches)) {
                $answer = $this->normalizeAnswer($answerMatches[1]);
                $currentQuestion['answer'] = $answer;
                $currentQuestion['type'] = $this->detectQuestionType($answer);
                continue;
            }

            if ($currentQuestion && !$hasImage && preg_match('/^(?:Tipe|Jenis|Type|Wangun|Bentuk(?:\s+Soal)?):\s*(.*)/iu', $cleanLine, $typeMatches)) {
                if ($this->isEssayKeyword($typeMatches[1])) {
                    $currentQuestion['answer'] = 'ESSAY';
                    $currentQuestion['type'] = 'essay';
                }
                continue;
            }

            if ($currentQuestion && !$hasImage && preg_match('/^(?:Tingkat|Kesulitan|Level|Difficulty):\s*(.*)/iu', $cleanLine, $difficultyMatches)) {
                $currentQuestion['difficulty'] = $this->normalizeDifficulty($difficultyMatches[1]);
                continue;
            }

            if (!$currentQuestion) {
                $pendingReading = $this->appendHtml($pendingReading, $line);
                continue;
            }

            /*
             * Perbaikan Penempatan Gambar dan Teks Stimulus Baru:
             * Jika gambar ditemukan SAAT opsi sudah mulai dibaca, maka itu pasti 
             * bagian dari stimulus untuk soal berikutnya. Jika opsi belum ada, 
             * gambar adalah pelengkap bacaan/soal saat ini.
             */
            if ($hasImage) {
                if (empty($currentQuestion['options'])) {
                    $currentQuestion['reading'] = $this->appendHtml($currentQuestion['reading'], $line);
                } else {
                    $questions[] = $currentQuestion;
                    $currentQuestion = null;
                    $pendingReading = $this->appendHtml('', $line);
                }
                continue;
            }

            if (empty($currentQuestion['options'])) {
                $currentQuestion['content'] = $this->appendHtml($currentQuestion['content'], $line);
                continue;
            }

            if ($this->isStartOfNextStimulus($line, $cleanLine, $hasImage, $nextCleanLine)) {
                $questions[] = $currentQuestion;
                $currentQuestion = null;
                $pendingReading = $this->appendHtml('', $line);
                continue;
            }

            $lastOptionKey = array_key_last($currentQuestion['options']);
            if ($lastOptionKey !== null) {
                $currentQuestion['options'][$lastOptionKey]['content'] = $this->appendHtml(
                    $currentQuestion['options'][$lastOptionKey]['content'],
                    $line
                );
            }
        }

        if ($currentQuestion) {
            $questions[] = $currentQuestion;
        }

        $importedCount = 0;

        foreach ($questions as $index => $questionData) {
            $number = $questionData['number'] ?? ($index + 1);

            /*
             * Rescue aman:
             * Jika soal sudah terbentuk tapi opsi kosong, scan ulang rawLines
             * dari nomor soal tersebut sampai sebelum nomor berikutnya.
             *
             * Ini memperbaiki kasus Bahasa Inggris nomor 12:
             * pertanyaan + opsi terpisah oleh gambar/halaman.
             */
            if (($questionData['type'] ?? '') !== 'essay' && empty($questionData['options'])) {
                $rescued = $this->rescueOptionsFromRawLines($rawLines, (int) $number);

                if (!empty($rescued['options'])) {
                    $questionData['options'] = $rescued['options'];

                    if (!empty(trim(strip_tags($rescued['content'] ?? '')))) {
                        $questionData['content'] = $rescued['content'];
                    }

                    if (!empty($rescued['reading'])) {
                        $questionData['reading'] = $this->appendHtml($questionData['reading'] ?? '', $rescued['reading']);
                    }
                }
            }

            if (isset($this->answerMap[$number])) {
                $questionData['answer'] = $questionData['answer'] ?: $this->answerMap[$number]['answer'];
                $questionData['difficulty'] = $this->answerMap[$number]['difficulty'] ?? $questionData['difficulty'];
                $questionData['type'] = $this->detectQuestionType($questionData['answer']);
            }

            // If inside an Essay section or answer resolves to ESSAY, ensure type stays essay
            if (($questionData['section_type'] ?? null) === 'essay' && empty($questionData['options']) && empty($questionData['answer'])) {
                $questionData['answer'] = 'ESSAY';
                $questionData['type'] = 'essay';
            }

            // If options were appended later after initial parsing inside an essay section without ESSAY key, revert to objective detection
            if (!empty($questionData['options']) && ($questionData['answer'] ?? '') === 'ESSAY' && ($questionData['section_type'] ?? null) === 'essay') {
                $questionData['answer'] = $this->answerMap[$number]['answer'] ?? '';
                $questionData['type'] = $this->detectQuestionType($questionData['answer']);
            }

            $questionData = $this->normalizeQuestionToFormFormat($questionData);

            if (!$this->validatePlain($questionData, $index)) {
                continue;
            }

            try {
                $this->savePlain($questionData);
                $importedCount++;
            } catch (\Throwable $e) {
                $this->errors[] = 'Soal Ke-' . $number . ': Gagal simpan (' . $e->getMessage() . ')';
            }
        }

        return [
            'count' => $importedCount,
            'errors' => $this->errors,
        ];
    }

    private function pushHtmlAsLines(string $html, array &$rawLines): void
    {
        $html = trim($html);

        if ($html === '') {
            return;
        }

        /*
         * Jangan pecah nomor soal secara global.
         * Ini menjaga mapel lain tetap aman dan menghindari nomor palsu.
         */
        $parts = explode('<br>', $html);

        foreach ($parts as $part) {
            $part = trim($part);

            if ($part !== '' || $this->containsImage($part)) {
                $rawLines[] = $part;
            }
        }
    }

    private function splitQuestionAndInlineOptions(string $html): array
    {
        $html = trim($html);

        if ($html === '') {
            return [
                'content' => '',
                'options' => [],
            ];
        }

        $options = $this->extractInlineOptions($html);

        /*
         * Kalau opsi kurang dari 2, jangan dipaksa pecah.
         * Ini mencegah kalimat biasa rusak.
         */
        if (count($options) < 2) {
            return [
                'content' => $html,
                'options' => [],
            ];
        }

        if (!preg_match('/(?:^|\s|[?!.:])(?:\(([A-Ea-e])\)|([A-Ea-e])[\.\):])\s*/u', $html, $firstMatch, PREG_OFFSET_CAPTURE)) {
            return [
                'content' => $html,
                'options' => [],
            ];
        }

        $firstOptionPos = $firstMatch[1][1] ?? null;

        if ($firstOptionPos === null) {
            return [
                'content' => $html,
                'options' => [],
            ];
        }

        $content = trim(substr($html, 0, $firstOptionPos));

        if ($content === '') {
            return [
                'content' => $html,
                'options' => [],
            ];
        }

        return [
            'content' => $content,
            'options' => $options,
        ];
    }

    private function extractInlineOptions(string $html): array
    {
        $options = [];

        /*
         * Membaca opsi:
         * A. Opsi
         * B. Opsi
         * A. OpsiB. OpsiC. Opsi
         *
         * Lookahead support:
         * - label opsi berikutnya
         * - nomor soal berikutnya
         * - akhir string
         */
        preg_match_all(
            '/(?:^|<br>|\s|(?<=[?!.:]))(?:\(([A-Ea-e])\)|([A-Ea-e])\s*[\.\):])\s*(.*?)(?=(?:<br>|\s|(?<=[?!.:]))?(?:\([A-Ea-e]\)|[A-Ea-e]\s*[\.\):])\s*|(?:<br>|\s)?(?:\(\d{1,3}\)|\d{1,3}[\.\)])\s*|$)/uis',
            $html,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $match) {
            $letter = strtoupper(trim($match[1] ?? ''));
            $content = trim($match[2] ?? '');

            if ($letter === '' || $content === '') {
                continue;
            }

            $index = $this->letterToIndex($letter);

            $options[$index] = [
                'content' => $content,
            ];
        }

        ksort($options);

        return $options;
    }

    private function rescueOptionsFromRawLines(array $rawLines, int $questionNumber): array
    {
        $found = false;
        $contentParts = [];
        $readingParts = [];
        $options = [];

        foreach ($rawLines as $line) {
            $line = trim((string) $line);
            $cleanLine = $this->cleanText($line);
            $hasImage = $this->containsImage($line);

            if ($cleanLine === '' && !$hasImage) {
                continue;
            }

            /*
             * Mulai scan dari nomor soal yang dicari.
             * Support:
             * 12. Soal
             * 12.Soal
             */
            if (
                !$found
                && preg_match('/^(?:\(\s*' . preg_quote((string) $questionNumber, '/') . '\s*\)|' . preg_quote((string) $questionNumber, '/') . '[\.\)]?)\s*(.*)/u', $cleanLine)
            ) {
                $found = true;

                $questionLine = preg_replace(
                    '/^(\s*<[^>]*>\s*)*(?:\(' . preg_quote((string) $questionNumber, '/') . '\)|' . preg_quote((string) $questionNumber, '/') . '[\.\)]?)\s*/iu',
                    '',
                    $line
                );

                $split = $this->splitQuestionAndInlineOptions($questionLine);

                if (!empty(trim(strip_tags($split['content'] ?? '')))) {
                    $contentParts[] = $split['content'];
                }

                foreach (($split['options'] ?? []) as $optionIndex => $optionData) {
                    $options[$optionIndex] = $optionData;
                }

                continue;
            }

            if (!$found) {
                continue;
            }

            /*
             * Berhenti ketika menemukan nomor soal berikutnya.
             */
            if (!$hasImage && $this->isNumberedQuestionLine($cleanLine, $questionNumber)) {
                break;
            }

            if (!$hasImage && $this->shouldSkipLine($cleanLine)) {
                continue;
            }

            if ($hasImage) {
                $readingParts[] = $line;
                continue;
            }

            /*
             * Ambil opsi A-E yang mungkin muncul sebelum/sesudah gambar.
             */
            if (preg_match('/^(?:\[\s*\]\s*)?(?:\(\s*([A-Ea-e])\s*\)|([A-Ea-e])\s*[\.\):])\s*(.*)/iu', $cleanLine, $optionMatches)) {
                $inlineOptions = $this->extractInlineOptions($line);

                if (count($inlineOptions) >= 2) {
                    foreach ($inlineOptions as $optionIndex => $optionData) {
                        $options[$optionIndex] = $optionData;
                    }
                } else {
                    $letter = strtoupper($optionMatches[1] ?: $optionMatches[2]);
                    $optionIndex = $this->letterToIndex($letter);
                    $optionContent = preg_replace('/^(\s*<[^>]*>\s*)*(?:\[\s*\]\s*)?(?:\(\s*[A-Ea-e]\s*\)|[A-Ea-e]\s*[\.\):])\s*/iu', '', $line);

                    $options[$optionIndex] = [
                        'content' => $optionContent,
                    ];
                }

                continue;
            }

            /*
             * Kalau belum ada opsi, baris masih dianggap bagian pertanyaan.
             * Kalau opsi sudah ada, baris tambahan ditempel ke opsi terakhir.
             */
            if (empty($options)) {
                $contentParts[] = $line;
            } else {
                $lastOptionKey = array_key_last($options);

                if ($lastOptionKey !== null) {
                    $options[$lastOptionKey]['content'] = $this->appendHtml(
                        $options[$lastOptionKey]['content'],
                        $line
                    );
                }
            }
        }

        ksort($options);

        return [
            'content' => implode('<br>', array_filter($contentParts)),
            'reading' => implode('<br>', array_filter($readingParts)),
            'options' => $options,
        ];
    }

    private function appendHtml(?string $base, ?string $addition): string
    {
        $base = trim((string) $base);
        $addition = trim((string) $addition);

        if ($addition === '') {
            return $base;
        }

        if ($base === '') {
            return $addition;
        }

        return $base . '<br>' . $addition;
    }

    private function isStartOfNextStimulus(string $htmlLine, string $cleanLine, bool $hasImage, ?string $nextCleanLine = null): bool
    {
        $upper = strtoupper(trim($cleanLine));

        // 1. Deteksi Kata Kunci Pemisah/Stimulus
        if (str_contains(strtolower($htmlLine), '<table')) {
            return true;
        }

        if ($cleanLine !== '') {
            $keywords = [
                'STIMULUS', 'PERHATIKAN ', 'BACALAH ', 'AMATI ', 'CERMATI ', 'SIMAKLAH ',
                // Bahasa Inggris
                'READ ', 'LOOK AT ', 'OBSERVE ', 'LISTEN ', 'PASSAGE ', 'DIALOGUE', 'DIALOG ', 'NOTICE ', 'ANNOUNCEMENT', 'TEXT FOR ', 'QUESTIONS ',
                // Bahasa Sunda
                'BACA ', 'PÉK ', 'PEK ', 'TENGETAN ', 'REGEPKEUN ', 'WACANA ', 'PAGUNEMAN ', 'TEKS PIKEUN ',
                '---', '===',
            ];
            foreach ($keywords as $keyword) {
                if (str_starts_with($upper, $keyword)) {
                    return true;
                }
            }
        }

        /*
         * Gambar tidak langsung dianggap stimulus soal berikutnya.
         * Kecuali sudah ditangani secara khusus di loop utama.
         */
        if ($hasImage) {
            return $nextCleanLine && $this->isNumberedQuestionLine($nextCleanLine, $this->getCurrentQuestionNumberFromHtml($htmlLine));
        }

        if ($cleanLine === '') {
            return false;
        }

        foreach (['KUNCI:', 'KONCI:', 'JAWABAN:', 'ANSWER:', 'KEY:', 'TIPE:', 'JENIS:', 'TYPE:', 'WANGUN:', 'BENTUK:', 'BENTUK SOAL:', 'TINGKAT:', 'KESULITAN:', 'LEVEL:', 'DIFFICULTY:'] as $prefix) {
            if (str_starts_with($upper, $prefix)) {
                return false;
            }
        }

        $currentNum = $this->getCurrentQuestionNumberFromHtml($htmlLine);

        if ($nextCleanLine && $this->isNumberedQuestionLine($nextCleanLine, $currentNum)) {
            return true;
        }

        $words = preg_split('/\s+/u', trim($cleanLine));

        // Jika ada banyak kata dan baris berikutnya adalah nomor soal, baru anggap stimulus
        return count(array_filter($words)) >= 10 && $nextCleanLine && $this->isNumberedQuestionLine($nextCleanLine, $currentNum);
    }

    private function normalizeQuestionToFormFormat(array $data): array
    {
        ksort($data['options']);

        $answerIndexes = $this->answerToIndexes($data['answer'] ?? '');

        if ($data['type'] === 'multiple_choice') {
            $data['correct_option'] = $answerIndexes[0] ?? 0;
            $data['options_single'] = $data['options'];
        }

        if ($data['type'] === 'multiple_choice_complex') {
            $data['correct_options_complex'] = $answerIndexes;
            $data['options_complex'] = $data['options'];
        }

        if ($data['type'] === 'boolean_grid') {
            $booleanValues = $this->answerToBooleanValues($data['answer'] ?? '');
            $gridCorrect = [];

            foreach ($data['options'] as $index => $option) {
                $gridCorrect[$index] = array_key_exists($index, $booleanValues)
                    ? $booleanValues[$index]
                    : null;
            }

            $data['grid_correct'] = $gridCorrect;
            $data['options_grid'] = $data['options'];
        }

        if ($data['type'] === 'matching') {
            $data['options_matching'] = $data['options'];
        }

        return $data;
    }

    private function savePlain(array $data): void
    {
        DB::transaction(function () use ($data) {
            $readingTextId = null;

            if (!empty(trim(strip_tags($data['reading'] ?? ''))) || $this->containsImage($data['reading'] ?? '')) {
                $readingText = ReadingText::create([
                    'subject_id' => $this->subjectId,
                    'code' => 'PET-' . time() . '-' . uniqid(),
                    'title' => 'Petunjuk Soal Otomatis',
                    'content' => $data['reading'],
                ]);

                $readingTextId = $readingText->id;
            }

            $question = Question::create([
                'subject_id' => $this->subjectId,
                'reading_text_id' => $readingTextId,
                'question_group_id' => null,
                'content' => $data['content'],
                'type' => $data['type'],
                'difficulty' => $data['difficulty'] ?? 'easy',
                'created_by' => auth()->check() ? auth()->user()->getInstitutionId() : null,
            ]);

            if ($data['type'] === 'multiple_choice') {
                $correctIndex = (int) ($data['correct_option'] ?? 0);

                foreach (($data['options_single'] ?? []) as $index => $option) {
                    $content = $option['content'] ?? '';

                    if (trim(strip_tags($content)) === '' && !$this->containsImage($content)) {
                        continue;
                    }

                    QuestionOption::create([
                        'question_id' => $question->id,
                        'content' => $content,
                        'is_correct' => (int) $index === $correctIndex,
                    ]);
                }

                return;
            }

            if ($data['type'] === 'multiple_choice_complex') {
                $correctIndexes = array_map('intval', $data['correct_options_complex'] ?? []);

                foreach (($data['options_complex'] ?? []) as $index => $option) {
                    $content = $option['content'] ?? '';

                    if (trim(strip_tags($content)) === '' && !$this->containsImage($content)) {
                        continue;
                    }

                    QuestionOption::create([
                        'question_id' => $question->id,
                        'content' => $content,
                        'is_correct' => in_array((int) $index, $correctIndexes, true),
                    ]);
                }

                return;
            }

            if ($data['type'] === 'boolean_grid') {
                foreach (($data['options_grid'] ?? []) as $index => $option) {
                    $content = $option['content'] ?? '';

                    if (trim(strip_tags($content)) === '' && !$this->containsImage($content)) {
                        continue;
                    }

                    if (!array_key_exists($index, $data['grid_correct']) || $data['grid_correct'][$index] === null) {
                        throw new \RuntimeException('Kunci Benar/Salah tidak lengkap pada baris ' . ((int) $index + 1));
                    }

                    QuestionOption::create([
                        'question_id' => $question->id,
                        'content' => $content,
                        'is_correct' => (int) $data['grid_correct'][$index] === 1,
                    ]);
                }

                return;
            }

            if ($data['type'] === 'matching') {
                foreach (($data['options_matching'] ?? []) as $pair) {
                    $left = $pair['left'] ?? '';
                    $right = $pair['right'] ?? '';

                    if ((trim(strip_tags($left)) === '' && !$this->containsImage($left))
                        || (trim(strip_tags($right)) === '' && !$this->containsImage($right))) {
                        continue;
                    }

                    QuestionOption::create([
                        'question_id' => $question->id,
                        'content' => $left,
                        'match_content' => $right,
                        'is_correct' => true,
                    ]);
                }
            }
        });
    }

    private function validatePlain(array $data, int $index): bool
    {
        $number = $data['number'] ?? ($index + 1);

        if (empty(trim(strip_tags($data['content'] ?? ''))) && !$this->containsImage($data['content'] ?? '')) {
            $this->errors[] = "Soal Ke-$number: Konten soal kosong.";
            return false;
        }

        if (($data['type'] ?? '') !== 'essay' && empty($data['options'])) {
            $this->errors[] = "Soal Ke-$number: Tidak ada pilihan jawaban yang ditemukan.";
            return false;
        }

        if (($data['type'] ?? '') !== 'essay' && count($data['options']) < 2) {
            $this->errors[] = "Soal Ke-$number: Minimal harus ada 2 opsi.";
            return false;
        }

        if (($data['type'] ?? '') !== 'essay' && empty($data['answer'])) {
            $this->errors[] = "Soal Ke-$number: Kunci jawaban tidak ditemukan. Pastikan tabel kunci akhir tersedia atau ada baris Kunci:.";
            return false;
        }

        if ($data['type'] === 'multiple_choice_complex' && empty($data['correct_options_complex'])) {
            $this->errors[] = "Soal Ke-$number: Pilihan ganda kompleks belum memiliki jawaban benar.";
            return false;
        }

        if (($data['type'] ?? '') === 'boolean_grid') {
            $booleanValues = $this->answerToBooleanValues($data['answer'] ?? '');

            if (count($booleanValues) < count($data['options'])) {
                $this->errors[] = "Soal Ke-$number: Jumlah kunci Benar/Salah tidak sesuai jumlah pernyataan. Kunci terbaca: " . ($data['answer'] ?? '-');
                return false;
            }

            foreach ($data['options'] as $optionIndex => $option) {
                if (!array_key_exists($optionIndex, $booleanValues)) {
                    $this->errors[] = "Soal Ke-$number: Kunci Benar/Salah baris ke-" . ((int) $optionIndex + 1) . " tidak ditemukan.";
                    return false;
                }
            }
        }

        return true;
    }

    private function containsImage(string $html): bool
    {
        return stripos($html, '<img') !== false
            || stripos($html, '[Gambar') !== false
            || stripos($html, '[Gagal Gambar]') !== false
            || stripos($html, '[Gambar Kosong]') !== false;
    }

    private function getNextCleanLine(array $rawLines, int $currentIndex): ?string
    {
        $total = count($rawLines);

        for ($i = $currentIndex + 1; $i < $total; $i++) {
            $line = $rawLines[$i] ?? '';
            $clean = $this->cleanText($line);

            if ($clean !== '' && !$this->shouldSkipLine($clean)) {
                return $clean;
            }
        }

        return null;
    }

    private function isNumberedQuestionLine(string $line, int $currentNumber = 0): bool
    {
        $line = trim($this->cleanText($line));

        if (!preg_match('/^(?:\(\d{1,3}\)|\d{1,3}[\.\)])\s*/u', $line, $matches)) {
            return false;
        }

        preg_match('/\d+/', $matches[0], $numMatches);
        $number = (int) $numMatches[0];

        // Jika sedang memproses soal N, maka nomor soal berikutnya harus > N
        // Ini mencegah list item 1, 2, 3 di dalam stimulus dianggap soal baru
        if ($currentNumber > 0 && $number <= $currentNumber && $number < 10) {
            return false;
        }

        return $number > 0 && $number <= 100;
    }

    private function getCurrentQuestionNumberFromHtml(string $html): int
    {
        if (preg_match('/^(\s*<[^>]*>\s*)*(?:\(\s*(\d{1,3})\s*\)|(\d{1,3})[\.\)])/iu', $html, $matches)) {
            return (int) ($matches[2] ?: $matches[3]);
        }
        return 0;
    }

    private function shouldSkipLine(string $line): bool
    {
        return preg_match('/^(?:BAGIAN|BAG[EÉ]AN|PART|SECTION)\s/iu', $line)
            || preg_match('/^ASESMEN\s+SUMATIF/iu', $line)
            || preg_match('/^(?:MATA\s+PELAJARAN|PANGAJARAN|SUBJECT)\b/iu', $line)
            || preg_match('/Tahun\s+Pelajaran\s*\d{4}/iu', $line)
            || preg_match('/^(?:Petunjuk|Pituduh|Instructions?)\s*:/iu', $line)
            || preg_match('/^[\x{2013}\x{2014}-]?\s*(?:Selamat\s+mengerjakan|Wilujeng\s+midamel)/iu', $line)
            || preg_match('/^(?:Sekolah|Sakola|School)\s*:/iu', $line)
            || preg_match('/^(?:Guru\s+Mapel|Guru|Teacher)\s*:/iu', $line)
            || preg_match('/^(?:Nama|Nami|Wasta|Name|Kelas|Class|Semester|Waktu|Time|Hari|Dinten|Tanggal|Date)\s*:/iu', $line)
            || preg_match('/^Berdoalah\s+sebelum/iu', $line)
            || preg_match('/^Read\s+(?:the\s+|following\s+)*(?:text|passage|dialog(?:ue)?)\s+(?:carefully|below)/iu', $line)
            || preg_match('/^Look\s+at\s+(?:the\s+)?picture\s+and\s+answer/iu', $line)
            || preg_match('/^Question\s+number\s+\d+/iu', $line)
            || preg_match('/^(?:(?:TABEL\s+)?(?:KUNCI|KONCI)\s+JAWABAN|ANSWER\s+KEY|KEY\s+ANSWER)/iu', $line);
    }

    private function cleanText(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\xc2\xa0", '&nbsp;'], ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }

    private function isEssayKeyword(?string $value): bool
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return false;
        }

        return preg_match('/^(?:ESSAY|ESAI|ESEY|URAIAN|PANANYA\s+URAIAN|ISIAN(?:\s+SINGKAT)?|SHORT\s+ANSWER|WRITING|SUBJEKTIF)(?:\b|$)/iu', $clean) === 1;
    }

    private function detectSectionType(string $cleanLine, ?string &$detectedType): bool
    {
        if (preg_match('/^(?:(?:BAGIAN|BAG[EÉ]AN|PART|SECTION)\s+[IVX0-9A-Z]+[\.\:\-]?\s*|SOAL\s+)?(?:ESSAY|ESAI|ESEY|URAIAN|PANANYA\s+URAIAN|ISIAN(?:\s+SINGKAT)?|SHORT\s+ANSWER|WRITING)(?:\b|\s*[:\-\/])/iu', $cleanLine)) {
            $detectedType = 'essay';
            return true;
        }

        if (preg_match('/^(?:(?:BAGIAN|BAG[EÉ]AN|PART|SECTION)\s+[IVX0-9A-Z]+[\.\:\-]?\s*|SOAL\s+)?(?:PILIHAN\s+GANDA(?:\s+KOMPLEKS)?|PG\s+KOMPLEKS|MULTIPLE\s+CHOICE|BENAR\s*(?:\/|ATAU)\s*SALAH|BENER\s*(?:\/|ATAWA)\s*SALAH|LERES\s*(?:\/|ATAWA)\s*SALAH|TRUE\s*(?:\/|OR)\s*FALSE|MENJODOHKAN|NGAJODOHKEUN|NGAGAND[EÉ]NGKEUN|MATCHING|READING)(?:\b|\s*[:\-\/])/iu', $cleanLine)) {
            $detectedType = null;
            return true;
        }

        return false;
    }

    private function normalizeAnswer(?string $answer): string
    {
        if ($this->isEssayKeyword($answer)) {
            return 'ESSAY';
        }

        $answer = strtoupper(trim((string) $answer));

        if ($answer === 'MATCHING') {
            return 'MATCHING';
        }

        $answer = str_replace(
            ["\xc2\xa0", '&nbsp;', '；', ';', '/', '|', '，', "\xe2\x80\x93", "\xe2\x80\x94", '–', '—'],
            [' ', ' ', ',', ',', ',', ',', ',', ',', ',', ',', ','],
            $answer
        );

        $answer = preg_replace('/\s+/u', ' ', $answer);
        $answer = trim($answer);

        if (
            preg_match_all('/\d+\s*[\.\)\-]\s*([BSTFL])/iu', $answer, $matches)
        ) {
            return implode(',', array_map(fn ($tok) => strtoupper($tok) === 'L' ? 'B' : strtoupper($tok), $matches[1]));
        }

        // Normalize hyphen separators between boolean/option tokens (e.g. "B - S - B - S")
        if (preg_match('/^[BSTFL\s,\-]+$/iu', $answer) && str_contains($answer, '-')) {
            $answer = str_replace('-', ',', $answer);
        }

        $compact = preg_replace('/\s+/u', '', $answer);

        // 1. Cek apakah ini format boolean grid (B,S,B | TRUE,FALSE,TRUE | LERES,SALAH)
        $booleanParts = explode(',', $answer);
        $isBooleanList = true;
        $normalizedBooleans = [];
        
        foreach ($booleanParts as $part) {
            $p = trim($part);
            if (preg_match('/^(TRUE|FALSE|BENAR|BENER|LERES|SALAH|T|F|B|L|S)$/iu', $p)) {
                $firstChar = strtoupper(substr($p, 0, 1));
                $normalizedBooleans[] = $firstChar === 'L' ? 'B' : $firstChar;
            } else {
                $isBooleanList = false;
                break;
            }
        }

        if ($isBooleanList && count($normalizedBooleans) > 0) {
            return implode(',', $normalizedBooleans);
        }

        // 2. Cek format single letters (A,B,C)
        if (preg_match('/^[A-E](,[A-E])*$/iu', $compact)) {
            return strtoupper($compact);
        }

        // 3. Extract letters A-E (Hanya jika bukan format boolean di atas)
        if (preg_match_all('/[A-E]/iu', $compact, $matches)) {
            // Pastikan tidak merusak kata-kata seperti TRUE/FALSE yang tersisa
            return implode(',', array_map('strtoupper', $matches[0]));
        }

        return strtoupper($compact);
    }

    private function detectQuestionType(?string $answer): string
    {
        $upper = strtoupper(trim((string) $answer));

        if ($upper === 'ESSAY') {
            return 'essay';
        }

        if ($upper === 'MATCHING') {
            return 'matching';
        }

        $answer = $this->normalizeAnswer($answer);

        if ($answer === '') {
            return 'multiple_choice';
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', strtoupper($answer)))));

        if (count($parts) > 1) {
            $onlyBoolean = true;

            foreach ($parts as $part) {
                if (!in_array($part, ['B', 'L', 'S', 'T', 'F', 'TRUE', 'FALSE', 'BENAR', 'BENER', 'LERES', 'SALAH'], true)) {
                    $onlyBoolean = false;
                    break;
                }
            }

            return $onlyBoolean ? 'boolean_grid' : 'multiple_choice_complex';
        }

        return 'multiple_choice';
    }

    private function normalizeDifficulty(?string $difficulty): string
    {
        $difficulty = strtolower(trim((string) $difficulty));

        if (str_contains($difficulty, 'sulit') || str_contains($difficulty, 'hard')) {
            return 'hard';
        }

        if (str_contains($difficulty, 'sedang') || str_contains($difficulty, 'medium')) {
            return 'medium';
        }

        return 'easy';
    }

    private function letterToIndex(string $letter): int
    {
        return $this->letterIndexMap[strtoupper($letter)] ?? 0;
    }

    private function answerToIndexes(?string $answer): array
    {
        $answer = $this->normalizeAnswer($answer);
        $parts = array_values(array_filter(array_map('trim', explode(',', strtoupper($answer)))));
        $indexes = [];

        foreach ($parts as $part) {
            if (isset($this->letterIndexMap[$part])) {
                $indexes[] = $this->letterIndexMap[$part];
            }
        }

        return array_values(array_unique($indexes));
    }

    private function answerToBooleanValues(?string $answer): array
    {
        $answer = $this->normalizeAnswer($answer);
        $parts = array_values(array_filter(array_map('trim', explode(',', strtoupper($answer)))));
        $values = [];

        foreach ($parts as $index => $part) {
            if (in_array($part, ['B', 'L', 'T', 'TRUE', 'BENAR', 'BENER', 'LERES'], true)) {
                $values[$index] = 1;
            } elseif (in_array($part, ['S', 'F', 'FALSE', 'SALAH'], true)) {
                $values[$index] = 0;
            }
        }

        return $values;
    }

    private function isAnswerKeyTable($table): bool
    {
        $rows = $table->getRows();

        if (count($rows) < 2) {
            return false;
        }

        $firstRowCells = $rows[0]->getCells();

        if (count($firstRowCells) < 2) {
            return false;
        }

        $headers = [];

        foreach ($firstRowCells as $cell) {
            $headers[] = strtolower($this->cleanText($this->extractHtmlFromElement($cell)));
        }

        $headerText = implode(' ', $headers);

        return str_contains($headerText, 'no')
            && (str_contains($headerText, 'kunci')
                || str_contains($headerText, 'konci')
                || str_contains($headerText, 'answer')
                || str_contains($headerText, 'key'));
    }

    private function isHeaderMetadataTable($table): bool
    {
        $rows = $table->getRows();
        if (empty($rows)) {
            return false;
        }

        $firstCells = $rows[0]->getCells();
        $firstRowText = '';
        foreach ($firstCells as $cell) {
            $firstRowText .= ' ' . strtolower($this->cleanText($this->extractHtmlFromElement($cell)));
        }

        if ((str_contains($firstRowText, 'nama') || str_contains($firstRowText, 'nami') || str_contains($firstRowText, 'name'))
            && (str_contains($firstRowText, 'hari')
                || str_contains($firstRowText, 'dinten')
                || str_contains($firstRowText, 'tanggal')
                || str_contains($firstRowText, 'waktu')
                || str_contains($firstRowText, 'date')
                || str_contains($firstRowText, 'time')
                || str_contains($firstRowText, 'subject'))) {
            return true;
        }

        if ((str_contains($firstRowText, 'materi') || str_contains($firstRowText, 'material'))
            && str_contains($firstRowText, 'indikator')
            && (str_contains($firstRowText, 'bentuk soal') || str_contains($firstRowText, 'type'))) {
            return true;
        }

        return false;
    }

    private function parseAnswerKeyTable($table): void
    {
        $rows = $table->getRows();
        $difficultyColIndex = null;

        if (!empty($rows)) {
            foreach ($rows[0]->getCells() as $colIdx => $cell) {
                $h = strtolower($this->cleanText($this->extractHtmlFromElement($cell)));
                if (str_contains($h, 'level') || str_contains($h, 'kesulitan') || str_contains($h, 'difficulty')) {
                    $difficultyColIndex = $colIdx;
                    break;
                }
            }
        }

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0) {
                continue;
            }

            $cells = $row->getCells();

            if (count($cells) < 2) {
                continue;
            }

            $numberText = $this->cleanText($this->extractHtmlFromElement($cells[0]));
            $answerText = $this->cleanText($this->extractHtmlFromElement($cells[1]));
            $difficultyText = ($difficultyColIndex !== null && isset($cells[$difficultyColIndex]))
                ? $this->cleanText($this->extractHtmlFromElement($cells[$difficultyColIndex]))
                : '';

            if (!preg_match('/\d+/', $numberText, $numberMatches)) {
                continue;
            }

            $number = (int) $numberMatches[0];

            if ($number <= 0 || $answerText === '') {
                continue;
            }

            $this->answerMap[$number] = [
                'answer' => $this->normalizeAnswer($answerText),
                'difficulty' => $this->normalizeDifficulty($difficultyText),
            ];
        }
    }

    private function isEnterpriseTable($table): bool
    {
        $rows = $table->getRows();

        if (count($rows) < 2) {
            return false;
        }

        $firstRowCells = $rows[0]->getCells();

        if (count($firstRowCells) >= 5) {
            $h1 = strtolower($this->cleanText($this->extractHtmlFromElement($firstRowCells[0] ?? null)));
            $h2 = strtolower($this->cleanText($this->extractHtmlFromElement($firstRowCells[1] ?? null)));

            return str_contains($h1, 'petunjuk') || str_contains($h2, 'soal');
        }

        return false;
    }

    private function convertEnterpriseTableToLines($table, array &$rawLines): void
    {
        foreach ($table->getRows() as $rowIndex => $row) {
            if ($rowIndex === 0) {
                continue;
            }

            $cells = $row->getCells();

            if (count($cells) < 9) {
                continue;
            }

            $reading = trim($this->extractHtmlFromElement($cells[0]));

            if (!empty(strip_tags($reading)) || $this->containsImage($reading)) {
                $rawLines[] = $reading;
            }

            $questionText = trim($this->extractHtmlFromElement($cells[1]));
            $rawLines[] = $rowIndex . '. ' . $questionText;

            for ($i = 0; $i < 5; $i++) {
                $option = trim($this->extractHtmlFromElement($cells[3 + $i]));

                if (!empty(strip_tags($option)) || $this->containsImage($option)) {
                    $letter = chr(65 + $i);
                    $rawLines[] = $letter . '. ' . $option;
                }
            }

            $answer = $this->cleanText($this->extractHtmlFromElement($cells[8]));

            if ($answer !== '') {
                $rawLines[] = 'Kunci: ' . $answer;
            }
        }
    }

    private function isBooleanGridTable($table): bool
    {
        $rows = $table->getRows();

        if (count($rows) < 2) {
            return false;
        }

        $firstRowCells = $rows[0]->getCells();

        if (count($firstRowCells) < 3) {
            return false;
        }

        $headers = [];

        foreach ($firstRowCells as $cell) {
            $headers[] = strtolower($this->cleanText($this->extractHtmlFromElement($cell)));
        }

        $headerText = implode(' ', $headers);

        $hasStatement = str_contains($headerText, 'pernyataan')
            || str_contains($headerText, 'statement')
            || str_contains($headerText, 'statements')
            || str_contains($headerText, 'kalimah')
            || str_contains($headerText, 'ungkara');

        $hasTrue = str_contains($headerText, 'benar')
            || str_contains($headerText, 'bener')
            || str_contains($headerText, 'leres')
            || str_contains($headerText, 'true');

        $hasFalse = str_contains($headerText, 'salah')
            || str_contains($headerText, 'false');

        return $hasStatement && $hasTrue && $hasFalse;
    }

    private function isMatchingTable($table): bool
    {
        $rows = $table->getRows();
        if (count($rows) < 2) {
            return false;
        }

        $firstRowCells = $rows[0]->getCells();
        if (count($firstRowCells) < 2 || count($firstRowCells) > 3) {
            return false;
        }

        $headers = [];
        foreach ($firstRowCells as $cell) {
            $headers[] = strtolower($this->cleanText($this->extractHtmlFromElement($cell)));
        }

        $headerText = implode(' ', $headers);
        $hasLeft = str_contains($headerText, 'premis')
            || str_contains($headerText, 'premise')
            || str_contains($headerText, 'sisi kiri')
            || str_contains($headerText, 'pernyataan')
            || str_contains($headerText, 'statement')
            || str_contains($headerText, 'kalimah')
            || str_contains($headerText, 'ungkara')
            || str_contains($headerText, 'column a');
        $hasRight = str_contains($headerText, 'pasangan')
            || str_contains($headerText, 'pair')
            || str_contains($headerText, 'match')
            || str_contains($headerText, 'answer')
            || str_contains($headerText, 'jodoh')
            || str_contains($headerText, 'sisi kanan')
            || str_contains($headerText, 'column b');

        return $hasLeft && $hasRight;
    }

    private function convertMatchingTableToLines($table, array &$rawLines): void
    {
        foreach ($table->getRows() as $rowIndex => $row) {
            if ($rowIndex === 0) {
                continue;
            }

            $cells = $row->getCells();
            if (count($cells) < 2) {
                continue;
            }

            $leftIndex = count($cells) >= 3 ? 1 : 0;
            $rightIndex = count($cells) >= 3 ? 2 : 1;

            $left = trim($this->extractHtmlFromElement($cells[$leftIndex]));
            $right = trim($this->extractHtmlFromElement($cells[$rightIndex]));

            if (($this->cleanText($left) === '' && !$this->containsImage($left))
                || ($this->cleanText($right) === '' && !$this->containsImage($right))) {
                continue;
            }

            $rawLines[] = '[MATCH_PAIR] ' . $left . ' [MATCH_SEP] ' . $right;
        }
    }

    private function convertGridTableToLines($table, array &$rawLines): void
    {
        $letters = range('A', 'Z');
        $keys = [];
        $hasAnyMark = false;

        foreach ($table->getRows() as $rowIndex => $row) {
            if ($rowIndex === 0) {
                continue;
            }

            $cells = $row->getCells();

            if (count($cells) < 3) {
                continue;
            }

            /*
             * Support:
             * 1. Pernyataan | Benar | Salah
             * 2. No | Statements | True | False
             */
            if (count($cells) >= 4) {
                $statementCellIndex = 1;
                $trueCellIndex = 2;
                $falseCellIndex = 3;
            } else {
                $statementCellIndex = 0;
                $trueCellIndex = 1;
                $falseCellIndex = 2;
            }

            $statement = trim($this->extractHtmlFromElement($cells[$statementCellIndex]));

            if ($this->cleanText($statement) === '' && !$this->containsImage($statement)) {
                continue;
            }

            $letter = $letters[count($keys)] ?? $letters[$rowIndex - 1] ?? 'A';
            $rawLines[] = $letter . '. ' . $statement;

            $benarMark = $this->cleanText($this->extractHtmlFromElement($cells[$trueCellIndex]));
            $salahMark = $this->cleanText($this->extractHtmlFromElement($cells[$falseCellIndex]));

            if ($this->hasBooleanMark($benarMark) && !$this->hasBooleanMark($salahMark)) {
                $keys[] = 'B';
                $hasAnyMark = true;
            } elseif ($this->hasBooleanMark($salahMark) && !$this->hasBooleanMark($benarMark)) {
                $keys[] = 'S';
                $hasAnyMark = true;
            } else {
                $keys[] = null;
            }
        }

        if ($hasAnyMark && !empty($keys)) {
            $filteredKeys = array_filter($keys, fn($key) => $key !== null);

            if (count($filteredKeys) === count($keys)) {
                $rawLines[] = 'Kunci: ' . implode(',', $filteredKeys);
            }
        }
    }

    private function hasBooleanMark(?string $value): bool
    {
        $value = trim((string) $value);

        if ($value === '') {
            return false;
        }

        return preg_match('/^(v|x|✓|✔|√|check|checked|ya|y|yes|muhun|no|benar|bener|leres|salah|true|false|t|f|b|l|s|1)$/iu', $value) === 1;
    }

    private function extractHtmlFromElement($element): string
    {
        if ($element === null) {
            return '';
        }

        $html = '';

        if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
            $html .= htmlspecialchars($element->getText(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\ListItemRun) {
            $prefix = $this->resolveListPrefix($element);
            $innerHtml = '';
            foreach ($element->getElements() as $child) {
                $innerHtml .= $this->extractHtmlFromElement($child);
            }
            $html .= $prefix . $innerHtml . '<br>';
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
            foreach ($element->getElements() as $child) {
                $html .= $this->extractHtmlFromElement($child);
            }
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\TextBreak) {
            $html .= '<br>';
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\Image) {
            $html .= $this->processImage($element);
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\ListItem) {
            $html .= '[LIST_ITEM_MARKER] ';

            $textObject = $element->getTextObject();
            $html .= $textObject ? $this->extractHtmlFromElement($textObject) : $element->getText();

            $html .= '<br>';
        } elseif ($element instanceof \PhpOffice\PhpWord\Element\Table) {
            $tableHtml = '<table class="table table-bordered table-sm my-2"><tbody>';
            foreach ($element->getRows() as $row) {
                $tableHtml .= '<tr>';
                foreach ($row->getCells() as $cell) {
                    $cellHtml = trim($this->extractHtmlFromElement($cell));
                    $cellHtml = str_replace('<br>', '<br/>', $cellHtml);
                    $tableHtml .= '<td>' . $cellHtml . '</td>';
                }
                $tableHtml .= '</tr>';
            }
            $tableHtml .= '</tbody></table>';
            $html .= $tableHtml;
        }

        if (method_exists($element, 'getElements')
            && !($element instanceof \PhpOffice\PhpWord\Element\TextRun)
            && !($element instanceof \PhpOffice\PhpWord\Element\ListItemRun)) {
            foreach ($element->getElements() as $child) {
                $html .= $this->extractHtmlFromElement($child);
            }
        }

        return $html;
    }

    private function resolveListPrefix(\PhpOffice\PhpWord\Element\ListItemRun $element): string
    {
        $style = $element->getStyle();
        $numStyleName = $style ? $style->getNumStyle() : null;
        $depth = (int) $element->getDepth();

        $format = 'bullet';
        $start = 1;

        if ($numStyleName) {
            $numbering = \PhpOffice\PhpWord\Style::getStyle($numStyleName);
            if ($numbering instanceof \PhpOffice\PhpWord\Style\Numbering) {
                $levels = $numbering->getLevels();
                if (isset($levels[$depth])) {
                    $format = $levels[$depth]->getFormat() ?: 'bullet';
                    $start = (int) ($levels[$depth]->getStart() ?: 1);
                }
            }
        } elseif ($style) {
            $listType = $style->getListType();
            if ($listType === \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER
                || $listType === \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER_NESTED) {
                $format = 'decimal';
            } elseif ($listType === \PhpOffice\PhpWord\Style\ListItem::TYPE_ALPHANUM) {
                $format = $depth === 1 ? 'lowerLetter' : 'decimal';
            }
        }

        $counterKey = ($numStyleName ?: 'default') . '_d' . $depth;
        if (!isset($this->listCounters[$counterKey])) {
            $this->listCounters[$counterKey] = $start;
        } else {
            $this->listCounters[$counterKey]++;
        }

        // Reset any deeper nested list counters when parent increments
        foreach (array_keys($this->listCounters) as $k) {
            if (str_starts_with($k, ($numStyleName ?: 'default') . '_d')) {
                $d = (int) substr($k, strrpos($k, '_d') + 2);
                if ($d > $depth) {
                    unset($this->listCounters[$k]);
                }
            }
        }

        $count = $this->listCounters[$counterKey];

        if ($format === 'decimal') {
            return $count . '. ';
        }

        if ($format === 'upperLetter' || $format === 'lowerLetter') {
            $letter = chr(64 + (($count - 1) % 26) + 1);
            return $letter . '. ';
        }

        return '[LIST_ITEM_MARKER] ';
    }

    private function processImage($imageElement): string
    {
        try {
            $source = $imageElement->getSource();
            $imageData = null;

            if (@is_readable($source) || str_starts_with($source, 'zip://') || str_starts_with($source, 'http')) {
                $imageData = file_get_contents($source);
            } else {
                $base64Image = $imageElement->getImageStringData(true);

                if (!empty($base64Image)) {
                    $imageData = base64_decode($base64Image);
                }
            }

            if (empty($imageData)) {
                return ' [Gambar Kosong] ';
            }

            $extension = $imageElement->getImageExtension() ?: 'png';
            if (in_array(strtolower($extension), ['emf', 'wmf', 'tiff', 'eps'])) {
                $extension = 'png';
            }
            $filename = 'img_' . time() . '_' . uniqid() . '.' . $extension;
            $path = 'uploads/questions/' . $filename;

            Storage::disk('public')->put($path, $imageData);

            $url = asset('storage/' . $path);

            return '<br><img src="' . $url . '" style="max-width: 100%; height: auto;" class="my-2"/><br>';
        } catch (\Throwable $e) {
            return ' [Gagal Gambar] ';
        }
    }

    private function sanitizeDocxImages($filePath): void
    {
        if (!class_exists('ZipArchive')) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) === true) {
            $unsupportedFiles = [];
            
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('/\.(emf|wmf|tiff|eps)$/i', $name)) {
                    $unsupportedFiles[] = $name;
                }
            }

            if (!empty($unsupportedFiles)) {
                // 1x1 transparent PNG base64
                $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
                
                foreach ($unsupportedFiles as $fileName) {
                    $zip->addFromString($fileName, $png1x1);
                }
            }
            
            $zip->close();
        }
    }
}