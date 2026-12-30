<x-layouts::app title="Create Company">
    <div class="w-full max-w-2xl space-y-6">
        <x-ui.page-heading title="Add company" description="Create a company profile." />

        <form method="POST" action="{{ route('companies.store') }}" class="space-y-6">
            @csrf
            <x-companies.form-fields />

            <x-ui.form-actions :cancel-href="route('companies.index')" submit-label="Create company" />
        </form>
    </div>
</x-layouts::app>
