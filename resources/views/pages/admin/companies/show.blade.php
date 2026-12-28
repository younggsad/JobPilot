<?php

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Company Details')] class extends Component
{
    #[Locked]
    public Company $company;

    public function mount(Company $company): void
    {
        $this->company = $company->load('user');
    }

    public function setBlocked(bool $blocked): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        DB::transaction(function () use ($blocked): void {
            $company = Company::query()->lockForUpdate()->findOrFail($this->company->id);
            if (($company->blocked_at !== null) !== $blocked) {
                $company->forceFill(['blocked_at' => $blocked ? now() : null])->save();
            }
            $this->company = $company->load('user');
        });
    }

    public function delete(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        DB::transaction(function (): void {
            $company = Company::query()->lockForUpdate()->findOrFail($this->company->id);
            $company->jobs()->delete();
            $company->delete();
        });

        $this->redirectRoute('admin.companies.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('admin.companies.index')">Back to companies</x-ui.back-link>
    <x-ui.panel class="space-y-4">
        <flux:heading size="xl">{{ $company->name }}</flux:heading>
        <flux:text>Owner: {{ $company->user->name }} ({{ $company->user->email }})</flux:text>
        <flux:text>Status: {{ $company->blocked_at ? 'Blocked' : 'Active' }}</flux:text>
        <flux:text>{{ $company->description }}</flux:text>
        <div class="flex flex-wrap gap-3">
            <flux:button
                wire:click="setBlocked({{ $company->blocked_at ? 'false' : 'true' }})"
                :variant="$company->blocked_at ? 'primary' : 'danger'"
            >
                {{ $company->blocked_at ? 'Unblock company' : 'Block company' }}
            </flux:button>
            <flux:modal.trigger name="delete-admin-company">
                <flux:button variant="danger">Delete company</flux:button>
            </flux:modal.trigger>
        </div>
    </x-ui.panel>
    <x-modals.confirm-delete
        name="delete-admin-company"
        title="Delete company?"
        description="This permanently deletes its jobs and applications."
    >
        <flux:button variant="danger" wire:click="delete">Delete company</flux:button>
    </x-modals.confirm-delete>
</div>
