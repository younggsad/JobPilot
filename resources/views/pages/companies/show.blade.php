<?php

use App\Models\Company;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Company Details')] class extends Component
{
    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('view', $company);

        $this->company = $company;
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->company);

        $this->company->delete();

        $this->redirectRoute('companies.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ $company->name }}</flux:heading>
            <flux:text class="mt-1">Company details</flux:text>
        </div>

        <div class="flex items-center gap-3">
            <flux:button
                wire:click="delete"
                wire:confirm="Are you sure you want to delete this company?"
                variant="danger"
                icon="trash"
            >
                Delete
            </flux:button>

            <flux:button :href="route('companies.edit', $company)" variant="primary" icon="pencil" wire:navigate>
                Edit company
            </flux:button>
        </div>
    </div>

    <div class="space-y-4 rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
        <div>
            <flux:heading size="sm">Website</flux:heading>

            @if ($company->website)
                <a
                    href="{{ $company->website }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-blue-600 hover:underline"
                >
                    {{ $company->website }}
                </a>
            @else
                <flux:text>Not provided</flux:text>
            @endif
        </div>

        <div>
            <flux:heading size="sm">Description</flux:heading>
            <flux:text class="mt-1">{{ $company->description ?: 'No description provided.' }}</flux:text>
        </div>
    </div>

    <div>
        <flux:button :href="route('companies.index')" variant="ghost" wire:navigate> Back to companies </flux:button>
    </div>
</div>
