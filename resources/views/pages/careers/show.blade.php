<?php

use App\Actions\JobApplication\SubmitJobApplication;
use App\Actions\JobReport\SubmitJobReport;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobReport;
use App\Services\SavedJob\RemoveSavedJobService;
use App\Services\SavedJob\SaveJobService;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.guest'), Title('Job Details')] class extends Component
{
    #[Locked]
    public Job $job;

    public string $cover_letter = '';

    public string $report_reason = '';

    public function mount(Job $job): void
    {
        abort_unless($job->status === JobStatus::Published && Job::query()->available()->whereKey($job)->exists(), 404);

        $this->job = $job->load('company');
    }

    public function hydrate(): void
    {
        abort_unless($this->job->isPublishedAndAvailable(), 403);
    }

    #[Computed]
    public function existingApplication(): ?JobApplication
    {
        return auth()->user()?->jobApplications()->where('job_id', $this->job->id)->first();
    }

    #[Computed]
    public function isSaved(): bool
    {
        return auth()->user()?->savedJobs()->where('job_listings.id', $this->job->id)->exists() ?? false;
    }

    #[Computed]
    public function hasReported(): bool
    {
        return auth()->check() && JobReport::query()
            ->where('user_id', auth()->id())
            ->where('job_id', $this->job->id)
            ->exists();
    }

    public function submitReport(SubmitJobReport $action): void
    {
        abort_unless(auth()->check(), 403);

        $validated = $this->validate([
            'report_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $action->execute(auth()->user(), $this->job, $validated['report_reason']);
        $this->reset('report_reason');
        unset($this->hasReported);
        Flux::modal('report-job')->close();
    }

    public function saveJob(SaveJobService $service): void
    {
        $this->authorize('manageSavedJobs', Job::class);

        $service->execute(auth()->user(), $this->job->id);
        unset($this->isSaved);
    }

    public function removeSavedJob(RemoveSavedJobService $service): void
    {
        $this->authorize('manageSavedJobs', Job::class);

        $service->execute(auth()->user(), $this->job->id);
        unset($this->isSaved);
    }

    protected function rules(): array
    {
        return ['cover_letter' => ['required', 'string', 'max:2000']];
    }

    public function apply(SubmitJobApplication $action): void
    {
        $this->authorize('create', [JobApplication::class, $this->job]);

        $validated = $this->validate();

        $application = $action->execute(auth()->user(), $this->job, $validated['cover_letter']);

        $this->redirectRoute('applications.show', $application, navigate: true);
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <div class="flex items-start justify-between gap-3">
        <x-ui.back-link :href="route('careers.index')">Back to careers</x-ui.back-link>

        @if (auth()->user()?->isEmployee() && auth()->user()->hasVerifiedEmail())
            <x-ui.save-job-button
                :saved="$this->isSaved"
                wire:click="{{ $this->isSaved ? 'removeSavedJob' : 'saveJob' }}"
            />
        @endif
    </div>

    <x-jobs.details :job="$job" />

    @if (auth()->user()?->isEmployee() && auth()->user()->hasVerifiedEmail())
        @if ($this->hasReported)
            <flux:text>You reported this job. The moderation team will review it.</flux:text>
        @else
            <div class="pb-4">
                <flux:modal.trigger name="report-job">
                    <flux:button variant="ghost" icon="flag">Report this job</flux:button>
                </flux:modal.trigger>
            </div>

            <flux:modal name="report-job" class="max-w-lg">
                <form wire:submit="submitReport" class="space-y-5">
                    <flux:heading size="lg">Report this job</flux:heading>
                    <flux:textarea wire:model="report_reason" label="Reason" rows="5" maxlength="2000" required />
                    @error('report_reason')
                        <flux:text color="red">{{ $message }}</flux:text>
                    @enderror
                    <flux:button type="submit" variant="danger" wire:loading.attr="disabled">Submit report</flux:button>
                </form>
            </flux:modal>
        @endif
    @endif

    @if (auth()->user()?->isEmployee() && $this->isSaved)
        <div class="pt-2">
            <flux:button :href="route('saved-jobs.index')" variant="ghost" icon="bookmark" wire:navigate>
                View saved jobs
            </flux:button>
        </div>
    @endif

    @guest
        <x-ui.panel class="space-y-3">
            <flux:heading size="lg">Apply for this job</flux:heading>
            <flux:text>Log in or register to submit an application.</flux:text>
            <flux:button :href="route('login')" variant="primary" wire:navigate>Log in to apply</flux:button>
        </x-ui.panel>
    @else
        @if (auth()->user()->isEmployee())
            <x-ui.panel class="space-y-4">
                <flux:heading size="lg">Apply for this job</flux:heading>

                @if ($this->existingApplication)
                    <flux:text>You have already applied for this job.</flux:text>
                    <flux:button :href="route('applications.show', $this->existingApplication)" wire:navigate>
                        View your application
                    </flux:button>
                @elseif (! auth()->user()->hasVerifiedEmail())
                    <flux:text>Verify your email before applying.</flux:text>
                @else
                    <form wire:submit="apply" class="space-y-4">
                        <flux:textarea
                            wire:model="cover_letter"
                            label="Cover letter"
                            description="A short message to the employer (up to 2,000 characters)."
                            rows="5"
                            maxlength="2000"
                            required
                        />

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                            Submit application
                        </flux:button>
                    </form>
                @endif
            </x-ui.panel>
        @endif
    @endguest
</div>
