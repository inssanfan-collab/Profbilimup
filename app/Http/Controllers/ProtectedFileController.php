<?php

namespace App\Http\Controllers;

use App\Enums\CuratorPermission;
use App\Enums\LessonProgressStatus;
use App\Models\Certificate;
use App\Models\LessonFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Отдаёт PDF сертификатов/справок и материалы уроков только тем, кому они положены.
 * Файлы лежат на приватном диске `local` и не доступны по прямой ссылке /storage/...
 */
class ProtectedFileController extends Controller
{
    public function certificate(Request $request, Certificate $certificate): StreamedResponse
    {
        $user = $request->user();
        $assignment = $certificate->courseAssignment;

        $allowed = $assignment->listener_id === $user->id
            || (($user->isAdmin() || $user->isCurator()) && $user->hasCourseAccess($assignment->course));

        abort_unless($allowed, 403);
        abort_unless($certificate->pdf_path && Storage::disk('local')->exists($certificate->pdf_path), 404);

        return Storage::disk('local')->response(
            $certificate->pdf_path,
            $certificate->certificate_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
            'inline',
        );
    }

    public function lessonFile(Request $request, LessonFile $file): StreamedResponse
    {
        $user = $request->user();
        $course = $file->lesson->courseModule->course;

        if ($user->isAdmin() || $user->isCurator()) {
            abort_unless($user->hasPermission(CuratorPermission::Courses) && $user->hasCourseAccess($course), 403);
        } else {
            $assignment = $user->courseAssignments()->where('course_id', $course->id)->first();

            abort_unless($assignment, 403);
            abort_if($assignment->isOverdue(), 403);

            $progress = $assignment->lessonProgress()->where('lesson_id', $file->lesson_id)->first();
            abort_if(! $progress || $progress->status === LessonProgressStatus::Locked, 403);
        }

        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }
}
