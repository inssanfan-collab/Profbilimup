<?php

namespace Tests\Feature;

use App\Enums\CuratorPermission;
use App\Livewire\Admin\Listeners\Form as ListenerForm;
use App\Livewire\Admin\Listeners\Index as ListenersIndex;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\User;
use App\Services\ProgressService;
use App\Services\TestGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ListenerAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    /** Слушатель, прошедший курс с тестом и получивший сертификат. */
    private function graduate(): array
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['created_by' => $admin->id, 'title' => 'Курс для удаления']);
        $module = CourseModule::factory()->for($course)->create();
        $lesson = Lesson::factory()->for($module, 'courseModule')->create();
        $lesson->test()->create(['title' => 'T', 'passing_score_percent' => 50]);
        $question = $lesson->test->questions()->create(['type' => 'single', 'question_text' => 'Q', 'order' => 1, 'points' => 1]);
        $correct = $question->choices()->create(['choice_text' => 'A', 'is_correct' => true, 'order' => 1]);

        $listener = User::factory()->create(['name' => 'Удаляемый Слушатель']);
        $listener->listenerProfile()->create(['full_name' => 'Удаляемый Слушатель Иванович']);
        $progress = app(ProgressService::class);
        $assignment = $progress->assignCourse($course, $listener, $admin, null);
        $progress->acceptAgreement($assignment);
        $grading = app(TestGradingService::class);
        $attempt = $grading->startAttempt($lesson->test, $listener);
        $grading->submitAttempt($attempt, [$question->id => ['selected_choice_ids' => [$correct->id]]]);

        return [$admin, $course, $listener, $assignment->fresh()];
    }

    private function deleteOwnAccount(User $listener): void
    {
        $this->actingAs($listener);
        Volt::test('profile.delete-user-form')->set('password', 'password')->call('deleteUser')->assertHasNoErrors();
        $this->assertGuest();
    }

    public function test_deleting_account_keeps_learning_history_and_certificate(): void
    {
        [, , $listener, $assignment] = $this->graduate();
        $certificate = $assignment->certificate;

        $this->deleteOwnAccount($listener);

        $this->assertSoftDeleted($listener);
        $this->assertDatabaseHas('course_assignments', ['id' => $assignment->id]);
        $this->assertDatabaseHas('test_attempts', ['listener_id' => $listener->id]);
        $this->assertDatabaseHas('listener_profiles', ['user_id' => $listener->id]);
        $this->assertDatabaseHas('certificates', ['id' => $certificate->id]);
        Storage::disk('local')->assertExists($certificate->pdf_path);
    }

    public function test_deleted_listener_cannot_log_in(): void
    {
        [, , $listener] = $this->graduate();
        $this->deleteOwnAccount($listener);

        $this->assertFalse(auth()->attempt(['email' => $listener->email, 'password' => 'password']));
    }

    public function test_certificate_of_deleted_listener_still_verifies_publicly(): void
    {
        [, , $listener, $assignment] = $this->graduate();
        $this->deleteOwnAccount($listener);

        $this->get(route('certificates.verify', $assignment->certificate->qr_token))
            ->assertOk()
            ->assertSee('Документ подлинный')
            ->assertSee('Удаляемый Слушатель Иванович');
    }

    public function test_admin_still_sees_deleted_listener_in_reports_and_can_download_certificate(): void
    {
        [$admin, $course, $listener, $assignment] = $this->graduate();
        $this->deleteOwnAccount($listener);

        $this->actingAs($admin);
        $this->get(route('admin.analytics.course', $course))->assertOk()->assertSee('Удаляемый Слушатель Иванович');
        $this->get(route('admin.analytics.listener', $listener))->assertOk();
        $this->get(route('admin.courses.assign', $course))->assertOk()->assertSee('Удаляемый Слушатель Иванович');
        $this->get(route('admin.analytics.course.export', $course))->assertOk();
        $this->get(route('files.certificate', $assignment->certificate))->assertOk();

        Livewire::actingAs($admin)->test(ListenersIndex::class)
            ->assertSee('Удаляемый Слушатель Иванович')
            ->assertSee('Удалён');
    }

    public function test_admin_can_restore_deleted_listener(): void
    {
        [$admin, , $listener] = $this->graduate();
        $this->deleteOwnAccount($listener);

        Livewire::actingAs($admin)->test(ListenersIndex::class)->call('restore', $listener->id);

        $this->assertNotSoftDeleted($listener);
        $this->assertTrue(auth()->attempt(['email' => $listener->email, 'password' => 'password']));
    }

    public function test_curator_cannot_restore_listener_outside_their_courses(): void
    {
        [, , $listener] = $this->graduate();
        $this->deleteOwnAccount($listener);

        $curator = User::factory()->curator([CuratorPermission::Listeners->value])->create();

        try {
            Livewire::actingAs($curator)->test(ListenersIndex::class)->call('restore', $listener->id);
            $this->fail('Куратор не должен находить слушателя вне своих курсов');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            // ожидаемо: слушатель вне области куратора
        }

        $this->assertSoftDeleted($listener);
    }

    public function test_creating_listener_with_email_of_deleted_account_suggests_restore(): void
    {
        [$admin, , $listener] = $this->graduate();
        $this->deleteOwnAccount($listener);

        Livewire::actingAs($admin)->test(ListenerForm::class)
            ->set('full_name', 'Новый')
            ->set('email', $listener->email)
            ->call('save')
            ->assertHasErrors('email')
            ->assertSee('Восстановите его в списке слушателей');
    }

    public function test_staff_cannot_delete_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get('/profile')->assertOk()->assertDontSeeLivewire('profile.delete-user-form');
        Volt::test('profile.delete-user-form')->set('password', 'password')->call('deleteUser')->assertForbidden();
        $this->assertNotSoftDeleted($admin);
    }
}
