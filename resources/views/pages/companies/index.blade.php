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
        <div class="jp-panel overflow-x-auto rounded-[1.5rem]">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="bg-blue-50/80 text-slate-700 dark:bg-blue-400/10 dark:text-blue-100">
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Website</th>
                        <th class="px-4 py-3 font-medium">Description</th>
                        <th class="px-4 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->companies as $company)
                        <tr class="border-t border-blue-100 dark:border-blue-300/10">
                            <td class="px-4 py-3 font-medium">{{ $company->name }}</td>

                            <td class="px-4 py-3">
                                @if ($company->website)
                                    <a
                                        href="{{ $company->website }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-blue-600 hover:underline dark:text-blue-300"
                                    >
                                        {{ $company->website }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>

                            <td class="px-4 py-3">{{ $company->description ?: '—' }}</td>

                            <td class="px-4 py-3 text-right">
                                @if ($company->blocked_at)
                                    <flux:badge color="red" size="sm">Blocked</flux:badge>
                                @else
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
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
