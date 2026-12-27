@props(['companies', 'salaryNotSpecified' => null])

@php
    $editing = $salaryNotSpecified !== null;
    $value = static function (string $field, string $default = '') use ($editing) {
        $input = $editing ? null : old($field, $default);

        return is_scalar($input) ? $input : null;
    };
@endphp

<flux:select name="company_id" :wire:model="$editing ? 'company_id' : null" label="Company" required>
    <flux:select.option value="">Select a company...</flux:select.option>

    @foreach ($companies as $company)
        <flux:select.option :value="$company->id" :selected="$value('company_id') == $company->id">
            {{ $company->name }}
        </flux:select.option>
    @endforeach
</flux:select>

<flux:input
    name="title"
    :wire:model="$editing ? 'title' : null"
    :value="$value('title')"
    label="Job title"
    placeholder="e.g. Senior PHP Developer"
    maxlength="255"
    required
/>

<flux:textarea
    name="description"
    error:name="description"
    :wire:model="$editing ? 'description' : null"
    label="Description"
    placeholder="Describe the responsibilities and requirements..."
    rows="6"
    maxlength="10000"
    required
>{{ $value('description') }}</flux:textarea>

<flux:input
    name="location"
    :wire:model="$editing ? 'location' : null"
    :value="$value('location')"
    label="Location"
    placeholder="e.g. Warsaw, Poland or Remote"
    maxlength="255"
/>

<div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
    <flux:select
        name="employment_type"
        :wire:model="$editing ? 'employment_type' : null"
        label="Employment type"
        placeholder="Select type"
        required
    >
        @foreach (\App\Enums\EmploymentType::cases() as $type)
            <flux:select.option value="{{ $type->value }}" :selected="$value('employment_type') === $type->value">
                {{ str($type->value)->replace('_', ' ')->title() }}
            </flux:select.option>
        @endforeach
    </flux:select>

    <flux:select
        name="workplace_type"
        :wire:model="$editing ? 'workplace_type' : null"
        label="Workplace type"
        placeholder="Select type"
        required
    >
        @foreach (\App\Enums\WorkplaceType::cases() as $type)
            <flux:select.option value="{{ $type->value }}" :selected="$value('workplace_type') === $type->value">
                {{ str($type->value)->replace('_', ' ')->title() }}
            </flux:select.option>
        @endforeach
    </flux:select>
</div>

<div class="space-y-4" x-data="{ hiddenSalary: @js(in_array($value('salary_not_specified'), [true, 1, '1'], true)) }">
    <flux:heading size="sm">Salary range</flux:heading>

    @if ($editing)
        <flux:checkbox wire:model.live="salary_not_specified" label="Salary not specified" />
    @else
        <flux:checkbox name="salary_not_specified" value="1" x-model="hiddenSalary" label="Salary not specified" />
    @endif

    @unless ($salaryNotSpecified)
        <fieldset
            class="grid grid-cols-1 items-start gap-4 sm:grid-cols-3"
            x-show="! hiddenSalary"
            x-bind:disabled="hiddenSalary"
        >
            <flux:input
                name="salary_min"
                :wire:model="$editing ? 'salary_min' : null"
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
                :wire:model="$editing ? 'salary_max' : null"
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
                :wire:model="$editing ? 'currency' : null"
                :value="$value('currency', 'EUR')"
                label="Currency"
                placeholder="EUR"
                maxlength="3"
                minlength="3"
                pattern="[A-Za-z]{3}"
                required
            />
        </fieldset>
    @endunless
</div>
