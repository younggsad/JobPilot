<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('User Details')] class extends Component
{
    #[Locked]
    public User $user;

    public function mount(User $user): void
    {
        $this->user = $user;
    }

    public function setBlocked(bool $blocked): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        DB::transaction(function () use ($blocked): void {
            $user = User::query()->lockForUpdate()->findOrFail($this->user->id);
            abort_if($user->isAdmin(), 403);
            if (($user->blocked_at !== null) !== $blocked) {
                $user->forceFill(['blocked_at' => $blocked ? now() : null])->save();
            }
            $this->user = $user;
        });
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('admin.users.index')">Back to users</x-ui.back-link>
    <x-ui.panel class="space-y-4">
        <flux:heading size="xl">{{ $user->name }}</flux:heading>
        <flux:text>{{ $user->email }}</flux:text>
        <flux:text>Role: {{ $user->role->value }}</flux:text>
        <flux:text>Status: {{ $user->blocked_at ? 'Blocked' : 'Active' }}</flux:text>
        @unless ($user->isAdmin())
            <flux:button
                wire:click="setBlocked({{ $user->blocked_at ? 'false' : 'true' }})"
                :variant="$user->blocked_at ? 'primary' : 'danger'"
            >
                {{ $user->blocked_at ? 'Unblock user' : 'Block user' }}
            </flux:button>
        @endunless
    </x-ui.panel>
</div>
