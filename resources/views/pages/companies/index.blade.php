<?php

use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Companies')] class extends Component
{
    #[Computed]
    public function companies(): Collection
    {
        return auth()->user()
            ->companies()
            ->latest()
            ->get();
    }
}; ?>

<div class="w-full space-y-6">
    <x-ui.page-heading title="Companies" description="Manage your company profiles.">
        <x-slot:actions>
            <flux:button :href="route('companies.create')" variant="primary" icon="plus" wire:navigate
                >Add company</flux:button>
        </x-slot:actions>
    </x-ui.page-heading>

    @if ($this->companies->isEmpty())
        <x-ui.empty-state
            title="No companies yet"
            description="Create your first company profile to publish job listings."
            icon="building-office"
        >
            <flux:button :href="route('companies.create')" variant="primary" wire:navigate>Add company</flux:button>
        </x-ui.empty-state>
    @else
        <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Website</th>
                        <th class="px-4 py-3 font-medium">Description</th>
                        <th class="px-4 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->companies as $company)
                        <tr class="border-t border-neutral-200 dark:border-neutral-700">
                            <td class="px-4 py-3 font-medium">{{ $company->name }}</td>

                            <td class="px-4 py-3">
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
                                    —
                                @endif
                            </td>

                            <td class="px-4 py-3">{{ $company->description ?: '—' }}</td>

                            <td class="px-4 py-3 text-right">
                                <flux:button
                                    :href="route('companies.show', $company)"
                                    variant="ghost"
                                    size="sm"
                                    wire:navigate
                                >
                                    View
                                </flux:button>

                                <flux:button
                                    :href="route('companies.edit', $company)"
                                    variant="ghost"
                                    size="sm"
                                    wire:navigate
                                >
                                    Edit
                                </flux:button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
