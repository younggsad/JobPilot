<?php

use App\Models\Company;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Edit Company')] class extends Component
{
    public Company $company;

    public string $name = '';

    public string $website = '';

    public string $description = '';

    public function mount(Company $company): void
    {
        $this->authorize('update', $company);

        $this->company = $company;

        $this->name = $company->name;
        $this->website = $company->website ?? '';
        $this->description = $company->description ?? '';
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function update(): void
    {
        $this->authorize('update', $this->company);

        $validated = $this->validate();

        $this->company->update($validated);

        $this->redirectRoute('companies.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-2xl space-y-6">
    <x-ui.page-heading title="Edit company" description="Update company information." />

    <form wire:submit="update" class="space-y-6">
        <x-companies.form-fields />

        <x-ui.form-actions :cancel-href="route('companies.index')" submit-label="Save changes" />
    </form>
</div>
