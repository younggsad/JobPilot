<x-layouts::app title="Create Job">
    <div class="w-full max-w-2xl space-y-6">
        <x-ui.page-heading title="Create job" description="Create a job listing for one of your companies." />

        <form
            method="POST"
            action="{{ route('jobs.store') }}"
            class="space-y-6"
            x-data="{ submitting: false }"
            x-on:submit="
                if (submitting) $event.preventDefault();
                submitting = true;
            "
            x-on:pageshow.window="submitting = false"
        >
            @csrf
            <x-jobs.form-fields :companies="$companies" />

            <fieldset x-bind:disabled="submitting">
                <x-ui.form-actions :cancel-href="route('jobs.index')" submit-label="Create job" />
            </fieldset>
        </form>
    </div>
</x-layouts::app>
