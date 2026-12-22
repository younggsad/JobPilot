<?php

use App\Enums\JobStatus;
use App\Models\Job;
use App\Validation\JobListingValidation;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Create Job')] class extends Component
{
    public ?int $company_id = null;

    public string $title = '';

    public string $description = '';

    public string $location = '';

    public string $employment_type = '';

    public string $workplace_type = '';

    public bool $salary_not_specified = false;

    public string $salary_min = '';

    public string $salary_max = '';

    public string $currency = 'EUR';

    #[Computed]
    public function companies(): Collection
    {
        return auth()->user()
            ->companies()
            ->whereNull('blocked_at')
            ->orderBy('name')
            ->get();
    }

    public function mount(): void
    {
        $this->authorize('create', Job::class);
    }

    protected function rules(): array
    {
        return JobListingValidation::rules(auth()->user()->id);
    }

    protected function messages(): array
    {
        return JobListingValidation::messages();
    }

    protected function prepareForValidation($attributes): array
    {
        return JobListingValidation::normalize($attributes);
    }

    public function save(): void
    {
        $this->authorize('create', Job::class);

        $validated = $this->validate();
        unset($validated['salary_not_specified']);

        $company = auth()->user()
            ->companies()
            ->whereNull('blocked_at')
            ->findOrFail($validated['company_id']);

        $company->jobs()->create([
            ...$validated,
            'status' => JobStatus::Draft,
        ]);

        $this->redirectRoute('jobs.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-2xl space-y-6">
    <x-ui.page-heading title="Create job" description="Create a job listing for one of your companies." />

    <form wire:submit="save" class="space-y-6">
        <x-jobs.form-fields :companies="$this->companies" :salary-not-specified="$salary_not_specified" />

        <x-ui.form-actions :cancel-href="route('jobs.index')" submit-label="Create job" />
    </form>
</div>
