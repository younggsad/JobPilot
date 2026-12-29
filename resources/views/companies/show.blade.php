<x-layouts::app title="Company Details">
    <div class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="xl">{{ $company->name }}</flux:heading>
                <flux:text class="mt-1">Company details</flux:text>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <flux:modal.trigger name="delete-company">
                    <flux:button variant="danger" icon="trash">Delete</flux:button>
                </flux:modal.trigger>

                <flux:button :href="route('companies.edit', $company)" variant="primary" icon="pencil" wire:navigate>
                    Edit company
                </flux:button>
            </div>
        </div>

        <x-modals.confirm-delete
            name="delete-company"
            title="Delete company?"
            description="This will permanently delete the company and its job listings."
        >
            <form method="POST" action="{{ route('companies.destroy', $company) }}">
                @csrf
                @method('DELETE')
                <flux:button variant="danger" icon="trash" type="submit">Delete company</flux:button>
            </form>
        </x-modals.confirm-delete>

        <x-ui.panel class="space-y-4">
            <div>
                <flux:heading size="sm">Website</flux:heading>

                @if ($company->website)
                    <a
                        href="{{ $company->website }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-blue-600 hover:underline"
                    >
                        {{ $company->website }}
                    </a>
                @else
                    <flux:text>Not provided</flux:text>
                @endif
            </div>

            <div>
                <flux:heading size="sm">Description</flux:heading>
                <flux:text class="mt-1">{{ $company->description ?: 'No description provided.' }}</flux:text>
            </div>
        </x-ui.panel>

        <div>
            <x-ui.back-link :href="route('companies.index')">Back to companies</x-ui.back-link>
        </div>
    </div>
</x-layouts::app>
