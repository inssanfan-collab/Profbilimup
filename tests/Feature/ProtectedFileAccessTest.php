<?php

namespace Tests\Feature;

use App\Enums\CertificateType;
use App\Enums\CuratorPermission;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProtectedFileAccessTest extends TestCase
{
    use RefreshDatabase;

    private function setUpCourse(): array
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['created_by' => $admin->id]);
        $module = CourseModule::factory()->for($course)->create();
        $lesson = Lesson::factory()->for($module, 'courseModule')->create();
        $listener = User::factory()->create();
        $assignment = app(ProgressService::class)->assignCourse($course, $listener, $admin, null);

        Storage::disk('local')->put('lesson-files/material.pdf', 'pdf');
        $file = $lesson->files()->create([
            'original_name' => 'material.pdf',
            'path' => 'lesson-files/material.pdf',
            'mime_type' => 'application/pdf',
            'size' => 3,
            'uploaded_by' => $admin->id,
        ]);

        Storage::disk('local')->put('certificates/УП-2026-000001.pdf', 'pdf');
        $certificate = Certificate::create([
            'course_assignment_id' => $assignment->id,
            'type' => CertificateType::Certificate,
            'certificate_number' => 'УП-2026-000001',
            'pdf_path' => 'certificates/УП-2026-000001.pdf',
            'qr_token' => Str::random(32),
            'issued_at' => now(),
        ]);

        return compact('admin', 'course', 'lesson', 'listener', 'assignment', 'file', 'certificate');
    }

    public function test_guest_cannot_download_certificate_or_lesson_file(): void
    {
        ['file' => $file, 'certificate' => $certificate] = $this->setUpCourse();

        $this->get(route('files.certificate', $certificate))->assertRedirect(route('login'));
        $this->get(route('files.lesson', $file))->assertRedirect(route('login'));
    }

    public function test_owner_and_admin_can_download_certificate_but_other_listener_cannot(): void
    {
        ['admin' => $admin, 'listener' => $listener, 'certificate' => $certificate] = $this->setUpCourse();

        $this->actingAs($listener)->get(route('files.certificate', $certificate))->assertOk();
        $this->actingAs($admin)->get(route('files.certificate', $certificate))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('files.certificate', $certificate))->assertForbidden();
    }

    public function test_curator_needs_course_scope_to_download_certificate(): void
    {
        ['certificate' => $certificate] = $this->setUpCourse();

        $outsider = User::factory()->curator([CuratorPermission::Analytics->value])->create();

        $this->actingAs($outsider)->get(route('files.certificate', $certificate))->assertForbidden();
    }

    public function test_lesson_file_requires_unlocked_lesson_in_own_assignment(): void
    {
        ['listener' => $listener, 'assignment' => $assignment, 'lesson' => $lesson, 'file' => $file] = $this->setUpCourse();

        $this->actingAs(User::factory()->create())->get(route('files.lesson', $file))->assertForbidden();

        $assignment->lessonProgress()->where('lesson_id', $lesson->id)->update(['status' => 'locked']);
        $this->actingAs($listener)->get(route('files.lesson', $file))->assertForbidden();

        app(ProgressService::class)->acceptAgreement($assignment->fresh());
        $this->actingAs($listener)->get(route('files.lesson', $file))->assertOk();
    }
}
