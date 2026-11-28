<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Сертификаты (PDF с ФИО) и материалы уроков раньше лежали на диске `public`
 * и открывались по прямой ссылке /storage/... без авторизации. Переносим их
 * на приватный диск `local`; отдаются они теперь через ProtectedFileController.
 * Пути в БД (certificates.pdf_path, lesson_files.path) не меняются.
 */
return new class extends Migration
{
    private const DIRECTORIES = ['certificates', 'lesson-files'];

    public function up(): void
    {
        $this->moveAll(Storage::disk('public'), Storage::disk('local'));
    }

    public function down(): void
    {
        $this->moveAll(Storage::disk('local'), Storage::disk('public'));
    }

    private function moveAll($from, $to): void
    {
        foreach (self::DIRECTORIES as $directory) {
            foreach ($from->allFiles($directory) as $path) {
                if (! $to->exists($path)) {
                    $to->writeStream($path, $from->readStream($path));
                }

                if ($to->exists($path) && $to->size($path) === $from->size($path)) {
                    $from->delete($path);
                }
            }
        }
    }
};
