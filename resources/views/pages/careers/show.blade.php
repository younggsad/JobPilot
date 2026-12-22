<?php

use App\Actions\JobApplication\SubmitJobApplication;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Support\Facades\DB;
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

    public function mount(Job $job): void
    {
        abort_unless($job->status === JobStatus::Published, 404);

        $this->job = $job->load('company');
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

    public function saveJob(): void
    {
        $job = Job::query()->findOrFail($this->job->id);
        $this->authorize('save', $job);

        DB::table('saved_jobs')->insertOrIgnore([
            'user_id' => auth()->id(),
            'job_id' => $job->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        unset($this->isSaved);
    }

    public function removeSavedJob(): void
    {
        abort_unless(auth()->user()?->isEmployee() && auth()->user()->hasVerifiedEmail(), 403);

        auth()->user()->savedJobs()->detach($this->job->id);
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
    <x-ui.back-link :href="route('careers.index')">Back to careers</x-ui.back-link>

    <x-jobs.details :job="$job" />

    @if (auth()->user()?->isEmployee())
        <x-ui.panel class="space-y-3">
            <flux:heading size="lg">Save for later</flux:heading>

            @if (! auth()->user()->hasVerifiedEmail())
                <flux:text>Verify your email before saving jobs.</flux:text>
            @elseif ($this->isSaved)
                <flux:text>This job is in your saved list.</flux:text>
                <div class="flex flex-wrap gap-2">
                    <flux:button wire:click="removeSavedJob" wire:loading.attr="disabled"
                        >Remove from saved</flux:button>
                    <flux:button :href="route('saved-jobs.index')" variant="ghost" wire:navigate
                        >View saved jobs</flux:button>
                </div>
            @else
                <flux:text>Keep this job in your personal list without applying.</flux:text>
                <flux:button wire:click="saveJob" wire:loading.attr="disabled">Save job</flux:button>
            @endif
        </x-ui.panel>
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
