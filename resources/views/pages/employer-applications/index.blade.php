<?php

use App\Actions\EmployerApplication\CreateEmployerApplication;
use App\Dto\EmployerApplication\EmployerApplicationData;
use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app'), Title('Employer Applications')] class extends Component
{
    use WithPagination;

    public string $company_name = '';

    public string $company_website = '';

    public string $description = '';

    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        return auth()->user()
            ->employerApplications()
            ->latest()
            ->paginate(10);
    }

    #[Computed]
    public function canSubmitApplication(): bool
    {
        return auth()->user()->canSubmitEmployerApplication();
    }

    protected function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'company_website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function save(CreateEmployerApplication $action): void
    {
        $validated = $this->validate();

        $action->execute(auth()->user(), EmployerApplicationData::fromValidated($validated));

        $this->reset('company_name', 'company_website', 'description');

        unset($this->applications, $this->canSubmitApplication);

        session()->flash('success', 'Your employer application has been submitted.');

        $this->redirectRoute('employer-applications.index', navigate: true);
    }
};
?>
<div class="mx-auto w-full max-w-4xl space-y-6">
    <x-ui.page-heading title="Employer Applications" description="Manage your applications for employer access." />

    @if (session('success'))
        <flux:callout variant="success"> {{ session('success') }} </flux:callout>
    @endif

    @if ($this->canSubmitApplication)
        <div class="jp-panel space-y-4 rounded-[1.5rem] p-6">
            <div>
                <flux:heading size="lg">Apply for employer access</flux:heading>

                <flux:text class="mt-1"> Submit your company details to request an employer account. </flux:text>
            </div>

            <form wire:submit="save" class="space-y-4">
                <flux:input wire:model="company_name" label="Company name" placeholder="e.g. Acme Inc." required />

                <flux:input
                    wire:model="company_website"
                    label="Company website"
                    placeholder="https://example.com"
                    type="url"
                />

                <flux:textarea
                    wire:model="description"
                    label="Company description"
                    placeholder="Tell us about your company..."
                    rows="4"
                />

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary"> Submit application </flux:button>
                </div>
            </form>
        </div>
    @endif

    <div class="space-y-4">
        <flux:heading size="lg">Your applications</flux:heading>

        @forelse ($this->applications as $application)
            <x-ui.panel wire:key="application-{{ $application->id }}" class="jp-panel-hover relative space-y-3">
                <a
                    href="{{ route('employer-applications.show', $application) }}"
                    wire:navigate
                    aria-label="View application for {{ $application->company_name }}"
                    class="absolute inset-0 rounded-[1.5rem] focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-accent"
                ></a>

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="font-medium">{{ $application->company_name }}</span>

                        <flux:text class="mt-3 text-sm">
                            Submitted {{ $application->created_at->format('M d, Y') }}
                        </flux:text>
                    </div>

                    <x-ui.status-badge :status="$application->status" />
                </div>

                @if ($application->company_website)
                    <flux:link
                        href="{{ $application->company_website }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="relative z-10"
                    >
                        {{ $application->company_website }}
                    </flux:link>
                @endif

                @if ($application->description)
                    <flux:text class="mt-3 text-sm"> {{ $application->description }} </flux:text>
                @endif

                @if ($application->status === EmployerApplicationStatus::Rejected && $application->rejection_reason)
                    <div class="rounded-lg bg-red-50 p-3 dark:bg-red-950">
                        <flux:text class="text-sm font-medium"> Rejection reason </flux:text>

                        <flux:text class="mt-1 text-sm"> {{ $application->rejection_reason }} </flux:text>
                    </div>
                @endif

                @if ($application->reviewed_at)
                    <flux:text class="text-xs text-zinc-500">
                        Reviewed {{ $application->reviewed_at->format('M d, Y') }}
                    </flux:text>
                @endif
            </x-ui.panel>
        @empty
            <x-ui.empty-state
                title="No applications yet"
                description="You haven't submitted an employer application yet."
                icon="clipboard-document-list"
            />
        @endforelse

        {{ $this->applications->links() }}
    </div>
</div>
