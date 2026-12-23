<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Create Company')] class extends Component
{
    public string $name = '';

    public string $website = '';

    public string $description = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();

        auth()->user()
            ->companies()
            ->create($validated);

        $this->redirectRoute('companies.index', navigate: true);
    }
}; ?>

<div class="w-full max-w-2xl space-y-6">
    <x-ui.page-heading title="Add company" description="Create a company profile." />

    <form wire:submit="save" class="space-y-6">
        <x-companies.form-fields />

        <x-ui.form-actions :cancel-href="route('companies.index')" submit-label="Create company" />
    </form>
</div>
