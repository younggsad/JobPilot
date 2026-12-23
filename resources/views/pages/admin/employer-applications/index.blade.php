<?php

use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Manage Employer Applications')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        return EmployerApplication::query()
            ->with('user:id,name,email')
            ->orderByRaw(
                'CASE WHEN status = ? THEN 0 ELSE 1 END',
                [EmployerApplicationStatus::Pending->value]
            )
            ->latest()
            ->paginate(10);
    }
};
?>

<div class="w-full max-w-5xl space-y-6">
    <x-ui.page-heading title="Employer Applications" description="Review and manage employer access requests." />

    <div class="space-y-4">
        @forelse ($this->applications as $application)
            <x-ui.panel wire:key="application-{{ $application->id }}" class="jp-panel-hover relative space-y-4">
                <a
                    href="{{ route('admin.employer-applications.show', $application) }}"
                    wire:navigate
                    aria-label="Review application for {{ $application->company_name }}"
                    class="absolute inset-0 z-10 rounded-3xl focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-[var(--color-accent)]"
                ></a>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:heading size="base"> {{ $application->company_name }} </flux:heading>

                        <flux:text class="mt-1 text-sm">
                            Submitted by {{ $application->user->name }} ({{ $application->user->email }})
                        </flux:text>

                        <flux:text class="mt-1 text-xs text-zinc-500">
                            {{ $application->created_at->format('M d, Y H:i') }}
                        </flux:text>
                    </div>

                    <x-ui.status-badge :status="$application->status" />
                </div>

                <div class="space-y-5">
                    @if ($application->company_website)
                        <div class="relative z-20 w-fit">
                            <flux:link
                                href="{{ $application->company_website }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {{ $application->company_website }}
                            </flux:link>
                        </div>
                    @endif

                    @if ($application->description)
                        <flux:text class="text-sm"> {{ $application->description }} </flux:text>
                    @endif
                </div>

                <div class="flex justify-end">
                    <span class="font-medium text-blue-700 dark:text-blue-200">Review application</span>
                </div>
            </x-ui.panel>
        @empty
            <x-ui.empty-state
                title="No applications found"
                description="There are no employer applications to review."
                icon="clipboard-document-list"
            />
        @endforelse

        {{ $this->applications->links() }}
    </div>
</div>
