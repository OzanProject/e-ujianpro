<?php

namespace App\Imports;

use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionsImport implements ToCollection, WithHeadingRow
{
    protected $subjectId;
    protected array $imageMap = [];
    public int $importedCount = 0;
    public array $errors = [];

    public function __construct($subjectId, array $imageMap = [])
    {
        $this->subjectId = $subjectId;
        $this->imageMap = $imageMap;
    }

    public function headingRow(): int
    {
        return 7; // Header starts at row 7 in the new professional template
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            try {
                // Validate required fields
                 if (!isset($row['soal']) || empty($row['soal'])) {
                    continue;
                }

                \Illuminate\Support\Facades\DB::transaction(function () use ($row) {
                    // Determine Type
                    $type = 'multiple_choice'; 
                    if (isset($row['jenis'])) {
                        $inputType = strtolower(trim($row['jenis']));
                        if (in_array($inputType, ['essay', 'uraian'])) {
                            $type = 'essay';
                        } elseif (in_array($inputType, ['multiple_choice_complex'])) {
                            $type = 'multiple_choice_complex';
                        } elseif (in_array($inputType, ['boolean_grid'])) {
                            $type = 'boolean_grid';
                        } elseif (in_array($inputType, ['matching', 'menjodohkan'])) {
                            $type = 'matching';
                        }
                    }

                    // Metadata: Difficulty
                    $difficulty = 'easy';
                    if (isset($row['tingkat_kesulitan'])) {
                        $diffInput = strtolower(trim($row['tingkat_kesulitan']));
                        if (in_array($diffInput, ['easy', 'medium', 'hard'])) {
                            $difficulty = $diffInput;
                        }
                    }

                    // Auto Create Reading Text (Petunjuk/Bacaan)
                    $readingTextId = null;
                    if (isset($row['petunjuk_bacaan']) && !empty(trim((string) $row['petunjuk_bacaan']))) {
                        $rt = \App\Models\ReadingText::create([
                            'subject_id' => $this->subjectId,
                            'title' => 'Petunjuk Teks Ekstraksi Excel',
                            'code' => 'PET-XLS-' . time() . '-' . uniqid(),
                            'content' => $this->resolveImages(nl2br(trim((string) $row['petunjuk_bacaan']))),
                            'created_by' => auth()->check() ? auth()->user()->getInstitutionId() : null,
                        ]);
                        $readingTextId = $rt->id;
                    }

                    // Grup Soal diabaikan sementara untuk simplifikasi template
                    $questionGroupId = null;

                    // Create Question
                    $question = Question::create([
                        'subject_id' => $this->subjectId,
                        'reading_text_id' => $readingTextId,
                        'question_group_id' => $questionGroupId,
                        'content' => $this->resolveImages((string) $row['soal']),
                        'type' => $type,
                        'difficulty' => $difficulty,
                        'created_by' => auth()->check() ? auth()->user()->getInstitutionId() : null,
                    ]);

                    // Handle Tags
                    if (isset($row['tags']) && !empty($row['tags'])) {
                        $tagNames = array_map('trim', explode(',', $row['tags']));
                        $tagIds = [];
                        foreach ($tagNames as $name) {
                            $tag = \App\Models\Tag::firstOrCreate(['name' => $name]);
                            $tagIds[] = $tag->id;
                        }
                        $question->tags()->sync($tagIds);
                    }

                    // Create Options
                    if (in_array($type, ['multiple_choice', 'multiple_choice_complex', 'boolean_grid', 'matching'])) {
                        $optionsData = [
                            'A' => isset($row['opsi_a']) ? $this->resolveImages((string) $row['opsi_a']) : null,
                            'B' => isset($row['opsi_b']) ? $this->resolveImages((string) $row['opsi_b']) : null,
                            'C' => isset($row['opsi_c']) ? $this->resolveImages((string) $row['opsi_c']) : null,
                            'D' => isset($row['opsi_d']) ? $this->resolveImages((string) $row['opsi_d']) : null,
                            'E' => isset($row['opsi_e']) ? $this->resolveImages((string) $row['opsi_e']) : null,
                        ];

                        $jawabanRaw = isset($row['jawaban']) ? strtoupper(trim($row['jawaban'])) : '';

                        if ($type === 'multiple_choice') {
                            foreach ($optionsData as $key => $content) {
                                if (!empty($content)) {
                                    QuestionOption::create([
                                        'question_id' => $question->id,
                                        'content' => $content,
                                        'is_correct' => ($key === $jawabanRaw),
                                    ]);
                                }
                            }
                        } elseif ($type === 'multiple_choice_complex') {
                            $jawabanRaw = str_replace('/', ',', $jawabanRaw);
                            $correctKeys = array_map('trim', explode(',', $jawabanRaw));
                            foreach ($optionsData as $key => $content) {
                                if (!empty($content)) {
                                    QuestionOption::create([
                                        'question_id' => $question->id,
                                        'content' => $content,
                                        'is_correct' => in_array($key, $correctKeys),
                                    ]);
                                }
                            }
                        } elseif ($type === 'boolean_grid') {
                            $jawabanRaw = str_replace('/', ',', $jawabanRaw);
                            $jawabanArray = array_map('trim', explode(',', $jawabanRaw));
                            $i = 0;
                            foreach ($optionsData as $key => $content) {
                                if (!empty($content)) {
                                    $isBenar = isset($jawabanArray[$i]) && $jawabanArray[$i] == 'B';
                                    QuestionOption::create([
                                        'question_id' => $question->id,
                                        'content' => $content,
                                        'is_correct' => $isBenar,
                                    ]);
                                    $i++;
                                }
                            }
                        } elseif ($type === 'matching') {
                            foreach ($optionsData as $key => $content) {
                                if (!empty($content)) {
                                    $separator = str_contains($content, '::') ? '::' : (str_contains($content, '=>') ? '=>' : null);
                                    if ($separator) {
                                        [$left, $right] = array_map('trim', explode($separator, $content, 2));
                                        if ($left !== '' && $right !== '') {
                                            QuestionOption::create([
                                                'question_id' => $question->id,
                                                'content' => $left,
                                                'match_content' => $right,
                                                'is_correct' => true,
                                            ]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                });
                $this->importedCount++;
            } catch (\Exception $e) {
                $this->errors[] = 'Baris Excel gagal diimport: ' . $e->getMessage();
                continue;
            }
        }
    }

    private function resolveImages(string $content): string
    {
        if (empty($this->imageMap) || $content === '') {
            return $content;
        }

        // Replace [IMG:filename.png] or {{filename.png}}
        $content = preg_replace_callback('/(?:\[IMG:([^\]]+)\]|\{\{([^}]+)\}\})/i', function ($m) {
            $rawName = trim($m[1] !== '' ? $m[1] : ($m[2] ?? ''));
            $key = strtolower(basename(str_replace('\\', '/', $rawName)));
            if (isset($this->imageMap[$key])) {
                return '<br><img src="' . $this->imageMap[$key] . '" style="max-width:100%;height:auto;" class="my-2"/><br>';
            }
            return $m[0];
        }, $content);

        // Replace relative <img src="folder/filename.png">
        $content = preg_replace_callback('/(<img[^>]+src=["\'])([^"\']+)(["\'][^>]*>)/i', function ($m) {
            $key = strtolower(basename(str_replace('\\', '/', $m[2])));
            if (isset($this->imageMap[$key])) {
                return $m[1] . $this->imageMap[$key] . $m[3];
            }
            return $m[0];
        }, $content);

        return $content;
    }
}
