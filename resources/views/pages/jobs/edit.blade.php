<?php

use App\Models\Job;
use App\Validation\JobListingValidation;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Edit Job')] class extends Component
{
    #[Locked]
    public Job $job;

    public int $company_id = 0;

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

    public function mount(Job $job): void
    {
        $this->job = $job;

        $this->authorize('update', $this->job);

        $this->company_id = $this->job->company_id;
        $this->title = $this->job->title;
        $this->description = $this->job->description;
        $this->location = $this->job->location ?? '';
        $this->employment_type = $this->job->employment_type->value;
        $this->workplace_type = $this->job->workplace_type->value;
        $this->salary_not_specified = $job->salary_min === null && $job->salary_max === null;
        $this->salary_min = str_replace('.00', '', $this->job->salary_min ?? '');
        $this->salary_max = str_replace('.00', '', $this->job->salary_max ?? '');
        $this->currency = $this->job->currency ?? 'EUR';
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

    public function update(): void
    {
        $this->authorize('update', $this->job);

        $validated = $this->validate();

        $company = auth()->user()
            ->companies()
            ->whereNull('blocked_at')
            ->findOrFail($validated['company_id']);

        $this->job->update([
            'company_id' => $company->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'location' => $validated['location'] ?? null,
            'employment_type' => $validated['employment_type'],
            'workplace_type' => $validated['workplace_type'],
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'currency' => $validated['currency'] ?? null,
        ]);

        $this->redirectRoute('jobs.show', ['job' => $this->job], navigate: true);
    }
}; ?>

<div class="w-full max-w-2xl space-y-6">
    <x-ui.page-heading title="Edit job" description="Update your job listing details." />

    <form wire:submit="update" class="space-y-6">
        <x-jobs.form-fields :companies="$this->companies" :salary-not-specified="$salary_not_specified" />

        <x-ui.form-actions :cancel-href="route('jobs.show', $job)" submit-label="Save changes" />
    </form>
</div>
