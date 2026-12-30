@props(['companies', 'job' => null])

@php
    $companyLocked = $job && $job->status !== \App\Enums\JobStatus::Draft;
    $defaults = [
        'company_id' => $job?->company_id,
        'title' => $job?->title,
        'description' => $job?->description,
        'location' => $job?->location,
        'employment_type' => $job?->employment_type->value,
        'workplace_type' => $job?->workplace_type->value,
        'salary_not_specified' => $job && $job->salary_min === null && $job->salary_max === null,
        'salary_min' => str_replace('.00', '', $job?->salary_min ?? ''),
        'salary_max' => str_replace('.00', '', $job?->salary_max ?? ''),
        'currency' => $job?->currency ?? 'EUR',
    ];
    $value = static function (string $field) use ($defaults) {
        $input = old($field, $defaults[$field]);

        return is_scalar($input) ? $input : null;
    };
    $selectedCompany = $job && ($companyLocked || old('original_company_id', $job->company_id) != $job->company_id)
        ? $job->company_id
        : $value('company_id');
@endphp

<flux:select
    name="company_id"
    label="Company"
    :disabled="$companyLocked"
    :description="$companyLocked ? 'The company cannot be changed after publication.' : null"
    :required="! $companyLocked"
>
    <flux:select.option value="">Select a company...</flux:select.option>

    @foreach ($companies as $company)
        <flux:select.option :value="$company->id" :selected="$selectedCompany == $company->id">
            {{ $company->name }}
        </flux:select.option>
    @endforeach
</flux:select>

<flux:input
    name="title"
    :value="$value('title')"
    label="Job title"
    placeholder="e.g. Senior PHP Developer"
    maxlength="255"
    required
/>

<flux:textarea
    name="description"
    error:name="description"
    label="Description"
    placeholder="Describe the responsibilities and requirements..."
    rows="6"
    maxlength="10000"
    required
>{{ $value('description') }}</flux:textarea>

<flux:input
    name="location"
    :value="$value('location')"
    label="Location"
    placeholder="e.g. Warsaw, Poland or Remote"
    maxlength="255"
/>

<div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
    <flux:select name="employment_type" label="Employment type" placeholder="Select type" required>
        @foreach (\App\Enums\EmploymentType::cases() as $type)
            <flux:select.option value="{{ $type->value }}" :selected="$value('employment_type') === $type->value">
                {{ str($type->value)->replace('_', ' ')->title() }}
            </flux:select.option>
        @endforeach
    </flux:select>

    <flux:select name="workplace_type" label="Workplace type" placeholder="Select type" required>
        @foreach (\App\Enums\WorkplaceType::cases() as $type)
            <flux:select.option value="{{ $type->value }}" :selected="$value('workplace_type') === $type->value">
                {{ str($type->value)->replace('_', ' ')->title() }}
            </flux:select.option>
        @endforeach
    </flux:select>
</div>

<div class="space-y-4" x-data="{ hiddenSalary: @js(in_array($value('salary_not_specified'), [true, 1, '1'], true)) }">
    <flux:heading size="sm">Salary range</flux:heading>

    <flux:checkbox name="salary_not_specified" value="1" x-model="hiddenSalary" label="Salary not specified" />

    <fieldset
        class="grid grid-cols-1 items-start gap-4 sm:grid-cols-3"
        x-show="! hiddenSalary"
        x-bind:disabled="hiddenSalary"
    >
        <flux:input
            name="salary_min"
            :value="$value('salary_min')"
            label="Minimum"
            type="number"
            min="0"
            max="99999999"
            step="1"
            placeholder="5000"
            required
        />

        <flux:input
            name="salary_max"
            :value="$value('salary_max')"
            label="Maximum"
            type="number"
            min="0"
            max="99999999"
            step="1"
            placeholder="7000"
            required
        />

        <flux:input
            name="currency"
            :value="$value('currency')"
            label="Currency"
            placeholder="EUR"
            maxlength="3"
            minlength="3"
            pattern="[A-Za-z]{3}"
            required
        />
    </fieldset>
</div>
