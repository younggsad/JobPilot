<?php

use App\Models\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Manage Companies')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function companies(): LengthAwarePaginator
    {
        return Company::query()->with('user')->latest()->paginate(20);
    }
}; ?>

<div class="w-full max-w-5xl space-y-6">
    <x-ui.page-heading title="Manage Companies" description="View, block, or remove companies." />
    <div class="space-y-3">
        @foreach ($this->companies as $company)
            <a
                href="{{ route('admin.companies.show', $company) }}"
                wire:navigate
                wire:key="company-{{ $company->id }}"
                class="jp-panel jp-panel-hover flex flex-wrap items-center justify-between gap-4 rounded-3xl p-6 text-inherit no-underline sm:p-7"
            >
                <div class="min-w-0">
                    <flux:heading size="base">{{ $company->name }}</flux:heading>
                    <flux:text>Owner: {{ $company->user->name }}</flux:text>
                    @if ($company->blocked_at)
                        <flux:text class="text-red-600">Blocked</flux:text>
                    @endif
                </div>
                <span class="font-medium text-blue-700 dark:text-blue-200">View details</span>
            </a>
        @endforeach
    </div>
    {{ $this->companies->links() }}
</div>
