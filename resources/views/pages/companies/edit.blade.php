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
    <div>
        <flux:heading size="xl">Edit company</flux:heading>
        <flux:text class="mt-1"> Update company information. </flux:text>
    </div>

    <form wire:submit="update" class="space-y-6">
        <flux:input wire:model="name" label="Company name" placeholder="e.g. Acme Inc." required />

        <flux:input wire:model="website" label="Website" placeholder="https://example.com" />

        <flux:textarea
            wire:model="description"
            label="Description"
            placeholder="Additional information about the company..."
            rows="4"
        />

        <div class="flex justify-end gap-3">
            <flux:button :href="route('companies.index')" variant="ghost" wire:navigate> Cancel </flux:button>

            <flux:button type="submit" variant="primary"> Save changes </flux:button>
        </div>
    </form>
</div>
