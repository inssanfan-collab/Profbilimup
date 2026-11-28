<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_branded_404(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Страница не найдена')
            ->assertSee('На главную')
            ->assertDontSee('Not Found');
    }

    public function test_expired_invite_link_explains_what_to_do(): void
    {
        $user = User::factory()->create(['must_set_password' => true]);
        $expired = URL::temporarySignedRoute('invite.accept', now()->subDay(), ['user' => $user->id]);

        $this->get($expired)
            ->assertForbidden()
            ->assertSee('Ссылка-приглашение недействительна')
            ->assertSee('Попросите администратора')
            ->assertDontSee('Invalid signature');
    }

    public function test_invite_error_is_translated_to_kazakh(): void
    {
        $user = User::factory()->create(['must_set_password' => true]);

        $this->withSession(['locale' => 'kk'])
            ->get(route('invite.accept', ['user' => $user->id]))
            ->assertForbidden()
            ->assertSee('Шақыру сілтемесі жарамсыз');
    }

    public function test_listener_opening_admin_sees_branded_403_with_link_to_cabinet(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden()
            ->assertSee('Доступ запрещён')
            ->assertSee('В личный кабинет')
            ->assertDontSee('Forbidden');
    }

    public function test_server_error_shows_branded_500_without_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/_boom', fn () => throw new \RuntimeException('secret internal detail'))->middleware('web');

        $this->get('/_boom')
            ->assertStatus(500)
            ->assertSee('Что-то пошло не так')
            ->assertDontSee('secret internal detail');
    }

    public function test_maintenance_page_has_no_navigation_buttons(): void
    {
        $html = view('errors.503')->render();

        $this->assertStringContainsString('Ведутся технические работы', $html);
        $this->assertStringNotContainsString('На главную', $html);
    }
}
