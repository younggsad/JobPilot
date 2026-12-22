<?php

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Manage Users')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function users(): LengthAwarePaginator
    {
        return User::query()->latest()->paginate(20);
    }
}; ?>

<div class="w-full max-w-5xl space-y-6">
    <x-ui.page-heading title="Users" description="View accounts and manage access." />
    <div class="space-y-3">
        @foreach ($this->users as $user)
            <a
                href="{{ route('admin.users.show', $user) }}"
                wire:navigate
                wire:key="user-{{ $user->id }}"
                class="jp-panel jp-panel-hover flex flex-wrap items-center justify-between gap-4 rounded-3xl p-6 text-inherit no-underline sm:p-7"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <x-ui.account-avatar :user="$user" />
                    <div class="min-w-0">
                        <flux:heading size="base">{{ $user->name }}</flux:heading>
                        <flux:text>{{ $user->email }} · {{ $user->role->value }}</flux:text>
                        @if ($user->blocked_at)
                            <flux:text class="text-red-600">Blocked</flux:text>
                        @endif
                    </div>
                </div>
                <span class="font-medium text-blue-700 dark:text-blue-200">View details</span>
            </a>
        @endforeach
    </div>
    {{ $this->users->links() }}
</div>
