<x-layouts::app title="Edit Company">
    <div class="w-full max-w-2xl space-y-6">
        <x-ui.page-heading title="Edit company" description="Update company information." />

        <form method="POST" action="{{ route('companies.update', $company) }}" class="space-y-6">
            @csrf
            @method('PUT')
            <x-companies.form-fields :company="$company" />

            <x-ui.form-actions :cancel-href="route('companies.index')" submit-label="Save changes" />
        </form>
    </div>
</x-layouts::app>
