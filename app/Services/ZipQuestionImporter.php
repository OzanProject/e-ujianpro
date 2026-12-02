<?php

namespace App\Services;

use App\Imports\QuestionsImport;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ZipQuestionImporter
{
    private const MAX_FILES = 500;
    private const MAX_TOTAL_BYTES = 52428800; // 50 MB
    private const QUESTION_EXTENSIONS = ['docx', 'xlsx', 'xls', 'csv'];
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    protected int $subjectId;

    public function __construct($subjectId)
    {
        $this->subjectId = (int) $subjectId;
    }

    /**
     * Extract a ZIP archive safely and import all supported question files inside it.
     *
     * @return array{count: int, files_processed: int, errors: array<int, string>}
     */
    public function import(string $zipPath): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $extractRoot = storage_path('app/temp_zip_' . uniqid('', true));
        File::makeDirectory($extractRoot, 0755, true);

        $totalImported = 0;
        $filesProcessed = 0;
        $errors = [];

        try {
            $extracted = $this->safeExtract($zipPath, $extractRoot);

            $questionFiles = $extracted['questions'];
            $imageFiles = $extracted['images'];

            if (empty($questionFiles)) {
                $errors[] = 'Tidak ditemukan file soal (.docx, .xlsx, .xls, .csv) di dalam arsip ZIP.';

                return [
                    'count' => 0,
                    'files_processed' => 0,
                    'errors' => $errors,
                ];
            }

            // Publish extracted images only if there are spreadsheet files that might reference them
            $hasSpreadsheets = collect($questionFiles)->contains(function ($item) {
                return in_array($item['ext'], ['xlsx', 'xls', 'csv'], true);
            });

            $imageMap = $hasSpreadsheets ? $this->publishImages($imageFiles) : [];

            usort($questionFiles, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

            foreach ($questionFiles as $fileInfo) {
                $filesProcessed++;
                $fileName = $fileInfo['name'];
                $fullPath = $fileInfo['path'];
                $ext = $fileInfo['ext'];

                try {
                    if ($ext === 'docx') {
                        $wordImporter = new WordQuestionImporter($this->subjectId);
                        $result = $wordImporter->import($fullPath);
                        $totalImported += (int) ($result['count'] ?? 0);

                        if (!empty($result['errors'])) {
                            foreach ($result['errors'] as $err) {
                                $errors[] = "[{$fileName}] {$err}";
                            }
                        }

                        if (($result['count'] ?? 0) === 0 && empty($result['errors'])) {
                            $errors[] = "[{$fileName}] Tidak ada soal yang terdeteksi di dalam file Word ini.";
                        }
                    } else {
                        $excelImporter = new QuestionsImport($this->subjectId, $imageMap);
                        Excel::import($excelImporter, $fullPath);
                        $totalImported += $excelImporter->importedCount;

                        foreach ($excelImporter->errors as $err) {
                            $errors[] = "[{$fileName}] {$err}";
                        }
                    }
                } catch (\Throwable $e) {
                    $errors[] = "[{$fileName}] Gagal memproses file: " . $e->getMessage();
                }
            }
        } finally {
            if (File::isDirectory($extractRoot)) {
                File::deleteDirectory($extractRoot);
            }
        }

        return [
            'count' => $totalImported,
            'files_processed' => $filesProcessed,
            'errors' => $errors,
        ];
    }

    /**
     * Safely extract supported question and image files while blocking Zip Slip and zip bombs.
     *
     * @return array{questions: array<int, array{name: string, path: string, ext: string}>, images: array<int, array{name: string, path: string, ext: string}>}
     */
    private function safeExtract(string $zipPath, string $extractRoot, int $depth = 0): array
    {
        $zip = new \ZipArchive();
        $openResult = $zip->open($zipPath);

        if ($openResult !== true) {
            throw new \RuntimeException('File ZIP tidak valid atau rusak.');
        }

        $questions = [];
        $images = [];
        $totalBytes = 0;

        try {
            if ($zip->numFiles > self::MAX_FILES) {
                throw new \RuntimeException('Jumlah file di dalam ZIP melebihi batas maksimal (' . self::MAX_FILES . ' file).');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!$stat) {
                    continue;
                }

                $entryName = str_replace('\\', '/', $stat['name']);

                // Skip directories, macOS metadata, and Office temp lock files
                if (str_ends_with($entryName, '/')
                    || str_starts_with($entryName, '__MACOSX/')
                    || str_contains($entryName, '/__MACOSX/')
                    || str_starts_with(basename($entryName), '~$')
                    || str_starts_with(basename($entryName), '.')) {
                    continue;
                }

                // Prevent Zip Slip / path traversal
                if (str_contains($entryName, '../')
                    || str_contains($entryName, '..\\')
                    || str_starts_with($entryName, '/')
                    || preg_match('/^[A-Za-z]:/', $entryName)) {
                    continue;
                }

                $totalBytes += (int) ($stat['size'] ?? 0);
                if ($totalBytes > self::MAX_TOTAL_BYTES) {
                    throw new \RuntimeException('Ukuran total isi ZIP melebihi batas maksimal 50 MB.');
                }

                $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                $isQuestion = in_array($ext, self::QUESTION_EXTENSIONS, true);
                $isImage = in_array($ext, self::IMAGE_EXTENSIONS, true);
                $isNestedZip = ($ext === 'zip' && $depth < 1);

                if (!$isQuestion && !$isImage && !$isNestedZip) {
                    continue;
                }

                $stream = $zip->getStream($stat['name']);
                if (!$stream) {
                    continue;
                }

                $safeRelPath = $i . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($entryName));
                $destPath = $extractRoot . DIRECTORY_SEPARATOR . $safeRelPath;
                $out = fopen($destPath, 'wb');
                if ($out) {
                    stream_copy_to_stream($stream, $out);
                    fclose($out);
                }
                fclose($stream);

                if ($isNestedZip) {
                    $nestedDir = $extractRoot . DIRECTORY_SEPARATOR . 'nested_' . $i;
                    File::makeDirectory($nestedDir, 0755, true);
                    $nested = $this->safeExtract($destPath, $nestedDir, $depth + 1);
                    $questions = array_merge($questions, $nested['questions']);
                    $images = array_merge($images, $nested['images']);
                } elseif ($isQuestion) {
                    $questions[] = [
                        'name' => basename($entryName),
                        'path' => $destPath,
                        'ext' => $ext,
                    ];
                } elseif ($isImage) {
                    $images[] = [
                        'name' => basename($entryName),
                        'path' => $destPath,
                        'ext' => $ext,
                    ];
                }
            }
        } finally {
            $zip->close();
        }

        return [
            'questions' => $questions,
            'images' => $images,
        ];
    }

    /**
     * Store extracted images on public disk and return lowercase filename => URL map.
     *
     * @param  array<int, array{name: string, path: string, ext: string}>  $imageFiles
     * @return array<string, string>
     */
    private function publishImages(array $imageFiles): array
    {
        $map = [];

        foreach ($imageFiles as $img) {
            $filename = 'zip_' . time() . '_' . uniqid() . '.' . $img['ext'];
            $storagePath = 'uploads/questions/' . $filename;
            $contents = file_get_contents($img['path']);

            if ($contents !== false) {
                Storage::disk('public')->put($storagePath, $contents);
                $map[strtolower($img['name'])] = asset('storage/' . $storagePath);
            }
        }

        return $map;
    }
}
