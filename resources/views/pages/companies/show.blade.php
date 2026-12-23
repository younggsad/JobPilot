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
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">{{ $company->name }}</flux:heading>
            <flux:text class="mt-1">Company details</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <flux:modal.trigger name="delete-company">
                <flux:button variant="danger" icon="trash">Delete</flux:button>
            </flux:modal.trigger>

            <flux:button :href="route('companies.edit', $company)" variant="primary" icon="pencil" wire:navigate>
                Edit company
            </flux:button>
        </div>
    </div>

    <x-modals.confirm-delete
        name="delete-company"
        title="Delete company?"
        description="This will permanently delete the company and its job listings."
    >
        <flux:button variant="danger" icon="trash" wire:click="delete">Delete company</flux:button>
    </x-modals.confirm-delete>

    <x-ui.panel class="space-y-4">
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
    </x-ui.panel>

    <div>
        <x-ui.back-link :href="route('companies.index')">Back to companies</x-ui.back-link>
    </div>
</div>
