@props(['companies', 'salaryNotSpecified' => false])

<flux:select wire:model="company_id" label="Company" required>
    <flux:select.option value="">Select a company...</flux:select.option>

    @foreach ($companies as $company)
        <flux:select.option :value="$company->id"> {{ $company->name }} </flux:select.option>
    @endforeach
</flux:select>

<flux:input wire:model="title" label="Job title" placeholder="e.g. Senior PHP Developer" maxlength="255" required />

<flux:textarea
    wire:model="description"
    label="Description"
    placeholder="Describe the responsibilities and requirements..."
    rows="6"
    maxlength="10000"
    required
/>

<flux:input wire:model="location" label="Location" placeholder="e.g. Warsaw, Poland or Remote" maxlength="255" />

<div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
    <flux:select wire:model="employment_type" label="Employment type" placeholder="Select type" required>
        @foreach (\App\Enums\EmploymentType::cases() as $type)
            <flux:select.option value="{{ $type->value }}">
                {{ str($type->value)->replace('_', ' ')->title() }}
            </flux:select.option>
        @endforeach
    </flux:select>

    <flux:select wire:model="workplace_type" label="Workplace type" placeholder="Select type" required>
        @foreach (\App\Enums\WorkplaceType::cases() as $type)
            <flux:select.option value="{{ $type->value }}">
                {{ str($type->value)->replace('_', ' ')->title() }}
            </flux:select.option>
        @endforeach
    </flux:select>
</div>

<div class="space-y-4">
    <flux:heading size="sm">Salary range</flux:heading>

    <flux:checkbox wire:model.live="salary_not_specified" label="Salary not specified" />

    @unless ($salaryNotSpecified)
        <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-3">
            <flux:input
                wire:model="salary_min"
                label="Minimum"
                type="number"
                min="0"
                max="99999999.99"
                step="0.01"
                placeholder="5000"
                required
            />

            <flux:input
                wire:model="salary_max"
                label="Maximum"
                type="number"
                min="0"
                max="99999999.99"
                step="0.01"
                placeholder="7000"
                required
            />

            <flux:input
                wire:model="currency"
                label="Currency"
                placeholder="EUR"
                maxlength="3"
                minlength="3"
                pattern="[A-Za-z]{3}"
                required
            />
        </div>
    @endunless
</div>
