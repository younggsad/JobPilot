<?php

use App\Dto\Job\JobFiltersDto;
use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;
use App\Models\Job;
use App\Repositories\Interfaces\JobRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.guest'), Title('Careers')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $employment_type = '';

    #[Url]
    public string $workplace_type = '';

    #[Url]
    public string $location = '';

    protected JobRepositoryInterface $jobRepository;

    public function boot(JobRepositoryInterface $jobRepository): void
    {
        $this->jobRepository = $jobRepository;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'employment_type', 'workplace_type', 'location'], true)) {
            $this->resetPage();
            unset($this->jobs);
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'employment_type', 'workplace_type', 'location');
        $this->resetPage();
        unset($this->jobs);
    }

    #[Computed]
    public function hasFilters(): bool
    {
        return filled(trim($this->search))
            || filled(trim($this->location))
            || filled($this->employment_type)
            || filled($this->workplace_type);
    }

    /** @return LengthAwarePaginator<int, Job> */
    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        $filters = JobFiltersDto::fromInput(
            search: $this->search,
            location: $this->location,
            employmentType: $this->employment_type,
            workplaceType: $this->workplace_type,
        );

        return $this->jobRepository->paginatePublished($filters);
    }

    /** @return list<int> */
    #[Computed]
    public function savedJobIds(): array
    {
        $user = auth()->user();

        if (! $user?->isEmployee() || ! $user->hasVerifiedEmail()) {
            return [];
        }

        $jobIds = array_column($this->jobs->items(), 'id');

        return $user->savedJobs()
            ->whereIn('job_listings.id', $jobIds)
            ->pluck('job_listings.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function toggleSavedJob(int $jobId): void
    {
        $user = auth()->user();
        abort_unless($user?->isEmployee() && $user->hasVerifiedEmail(), 403);

        $job = Job::query()->findOrFail($jobId);

        if ($user->savedJobs()->where('job_listings.id', $job->id)->exists()) {
            $user->savedJobs()->detach($job->id);
        } else {
            $this->authorize('save', $job);

            DB::table('saved_jobs')->insertOrIgnore([
                'user_id' => $user->id,
                'job_id' => $job->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        unset($this->savedJobIds);
    }
}; ?>

<div class="w-full space-y-6">
    <x-ui.page-heading title="Find your next job" description="Explore available job opportunities." />

    <div class="jp-panel space-y-4 rounded-3xl p-5 sm:p-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <flux:input
                wire:model.live.debounce.350ms="search"
                label="Keywords"
                placeholder="Job title, description or company"
                type="search"
                maxlength="100"
            />
            <flux:input
                wire:model.live.debounce.350ms="location"
                label="Location"
                placeholder="City or region"
                maxlength="100"
            />
            <flux:select wire:model.live="employment_type" label="Employment type">
                <flux:select.option value="">All employment types</flux:select.option>
                @foreach (EmploymentType::cases() as $type)
                    <flux:select.option :value="$type->value">
                        {{ str($type->value)->replace('_', ' ')->title() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="workplace_type" label="Workplace type">
                <flux:select.option value="">All workplace types</flux:select.option>
                @foreach (WorkplaceType::cases() as $type)
                    <flux:select.option :value="$type->value">
                        {{ str($type->value)->replace('_', ' ')->title() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        @if ($this->hasFilters)
            <div class="flex justify-end">
                <flux:button variant="ghost" size="sm" wire:click="clearFilters">Clear filters</flux:button>
            </div>
        @endif
    </div>

    @if ($this->jobs->isEmpty())
        <x-ui.empty-state
            title="No jobs found"
            :description="$this->hasFilters ? 'Try different keywords or clear your filters.' : 'There are currently no published job listings.'"
            icon="briefcase"
        >
            @if ($this->hasFilters)
                <flux:button variant="primary" wire:click="clearFilters">Clear filters</flux:button>
            @endif
        </x-ui.empty-state>
    @else
        <div class="space-y-4">
            @foreach ($this->jobs as $job)
                <x-ui.job-card :job="$job" :href="route('careers.show', $job)" wire:key="job-{{ $job->id }}">
                    @if (auth()->user()?->isEmployee() && auth()->user()->hasVerifiedEmail())
                        <x-slot:saveButton>
                            <x-ui.save-job-button
                                :saved="in_array($job->id, $this->savedJobIds, true)"
                                wire:click="toggleSavedJob({{ $job->id }})"
                            />
                        </x-slot:saveButton>
                    @endif
                </x-ui.job-card>
            @endforeach
        </div>

        {{ $this->jobs->links() }}
    @endif
</div>
