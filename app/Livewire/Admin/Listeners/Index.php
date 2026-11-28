<?php

namespace App\Livewire\Admin\Listeners;

use App\Enums\CuratorPermission;
use App\Enums\UserRole;
use App\Livewire\Concerns\HasPageHeader;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\URL as UrlFacade;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasPageHeader, WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->hasPermission(CuratorPermission::Listeners), 403);
    }

    public function inviteLink(User $user): string
    {
        return UrlFacade::temporarySignedRoute('invite.accept', now()->addDays(14), ['user' => $user->id]);
    }

    /**
     * Восстановить аккаунт слушателя, который удалил его сам (история обучения не терялась).
     */
    public function restore(int $userId): void
    {
        $listener = $this->listenersQuery()->onlyTrashed()->findOrFail($userId);

        $listener->restore();
    }

    private function listenersQuery()
    {
        $courseIds = auth()->user()->scopedCourseIds();

        return User::withTrashed()
            ->where('role', UserRole::Listener)
            ->when($courseIds !== null, fn ($query) => $query->whereHas(
                'courseAssignments',
                fn ($q) => $q->whereIn('course_id', $courseIds),
            ));
    }

    public function render(): View
    {
        $listeners = $this->listenersQuery()
            ->with('listenerProfile')
            ->when($this->search !== '', fn ($query) => $query
                ->where(fn ($q) => $q
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.listeners.index', ['listeners' => $listeners])
            ->layout('layouts.app', ['header' => $this->pageHeader(__('Слушатели'))]);
    }
}
