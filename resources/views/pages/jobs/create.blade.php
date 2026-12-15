<?php

use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\WorkplaceType;
use App\Models\Job;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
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

    public string $salary_min = '';

    public string $salary_max = '';

    public string $currency = 'EUR';

    #[Computed]
    public function companies(): Collection
    {
        return auth()->user()
            ->companies()
            ->orderBy('name')
            ->get();
    }

    public function mount(): void
    {
        $this->authorize('create', Job::class);
    }

    protected function rules(): array
    {
        return [
            'company_id' => [
                'required',
                'integer',
                Rule::exists('companies', 'id')
                    ->where('user_id', auth()->id()),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type' => [
                'required',
                Rule::enum(EmploymentType::class),
            ],
            'workplace_type' => [
                'required',
                Rule::enum(WorkplaceType::class),
            ],
            'salary_min' => [
                'nullable',
                'numeric',
                'min:0',
                'required_with:salary_max',
            ],
            'salary_max' => [
                'nullable',
                'numeric',
                'min:0',
                'required_with:salary_min',
                'gte:salary_min',
            ],
            'currency' => [
                'nullable',
                'string',
                'size:3',
                'alpha:ascii',
                'required_with:salary_min,salary_max',
            ],
        ];
    }

    public function save(): void
    {
        $this->authorize('create', Job::class);

        $validated = $this->validate();

        $company = auth()->user()
            ->companies()
            ->findOrFail($validated['company_id']);

        $company->jobs()->create([
            ...$validated,
            'status' => JobStatus::Draft,
        ]);

        $this->redirectRoute('jobs.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-2xl space-y-6">
    <div>
        <flux:heading size="xl">Create job</flux:heading>
        <flux:text class="mt-1"> Create a job listing for one of your companies. </flux:text>
    </div>

    <form wire:submit="save" class="space-y-6">
        <flux:select wire:model="company_id" label="Company" required>
            <flux:select.option value="">Select a company...</flux:select.option>

            @foreach ($this->companies as $company)
                <flux:select.option :value="$company->id"> {{ $company->name }} </flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="title" label="Job title" placeholder="e.g. Senior PHP Developer" required />

        <flux:textarea
            wire:model="description"
            label="Description"
            placeholder="Describe the responsibilities and requirements..."
            rows="6"
            required
        />

        <flux:input wire:model="location" label="Location" placeholder="e.g. Warsaw, Poland or Remote" />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <flux:select wire:model="employment_type" label="Employment type" placeholder="Select type" required>
                @foreach (EmploymentType::cases() as $type)
                    <flux:select.option value="{{ $type->value }}">
                        {{ str($type->value)->replace('_', ' ')->title() }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="workplace_type" label="Workplace type" placeholder="Select type" required>
                @foreach (WorkplaceType::cases() as $type)
                    <flux:select.option value="{{ $type->value }}">
                        {{ str($type->value)->replace('_', ' ')->title() }}
                    </flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div>
            <flux:heading size="sm">Salary range</flux:heading>
            <flux:text class="mt-1 mb-3"> Optional. Specify both minimum and maximum salary. </flux:text>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <flux:input wire:model="salary_min" label="Minimum" type="number" min="0" step="1" placeholder="5000" />

                <flux:input wire:model="salary_max" label="Maximum" type="number" min="0" step="1" placeholder="7000" />

                <flux:input wire:model="currency" label="Currency" placeholder="EUR" maxlength="3" />
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <flux:button :href="route('jobs.index')" variant="ghost" wire:navigate> Cancel </flux:button>

            <flux:button type="submit" variant="primary"> Create job </flux:button>
        </div>
    </form>
</div>
