<?php

use App\Actions\EmployerApplication\CreateEmployerApplication;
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

        $action->execute(auth()->user(), $validated);

        $this->reset('company_name', 'company_website', 'description');

        unset($this->applications, $this->canSubmitApplication);

        session()->flash('success', 'Your employer application has been submitted.');

        $this->redirectRoute('employer-applications.index', navigate: true);
    }
};
?>
<div class="w-full max-w-4xl space-y-6">
    <div>
        <flux:heading size="xl">Employer Applications</flux:heading>

        <flux:text class="mt-1"> Manage your applications for employer access. </flux:text>
    </div>

    @if (session('success'))
        <flux:callout variant="success"> {{ session('success') }} </flux:callout>
    @endif

    @if ($this->canSubmitApplication)
        <div class="space-y-4 rounded-xl border p-5">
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
            <div wire:key="application-{{ $application->id }}" class="space-y-3 rounded-xl border p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:link
                            :href="route('employer-applications.show', $application)"
                            wire:navigate
                            class="font-medium"
                        >
                            {{ $application->company_name }}
                        </flux:link>

                        <flux:text class="mt-3 text-sm">
                            Submitted {{ $application->created_at->format('M d, Y') }}
                        </flux:text>
                    </div>

                    @if ($application->status === EmployerApplicationStatus::Pending)
                        <flux:badge color="yellow">Pending</flux:badge>
                    @elseif ($application->status === EmployerApplicationStatus::Approved)
                        <flux:badge color="green">Approved</flux:badge>
                    @elseif ($application->status === EmployerApplicationStatus::Rejected)
                        <flux:badge color="red">Rejected</flux:badge>
                    @elseif ($application->status === EmployerApplicationStatus::Cancelled)
                        <flux:badge color="zinc">Cancelled</flux:badge>
                    @endif
                </div>

                @if ($application->company_website)
                    <flux:link href="{{ $application->company_website }}" target="_blank" rel="noopener noreferrer">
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
            </div>
        @empty
            <div class="rounded-xl border border-dashed p-8 text-center">
                <flux:heading size="lg">No applications yet</flux:heading>

                <flux:text class="mt-2"> You haven't submitted an employer application. </flux:text>
            </div>
        @endforelse

        {{ $this->applications->links() }}
    </div>
</div>
