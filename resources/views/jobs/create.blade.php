<x-layouts::app title="Create Job">
    <div class="w-full max-w-2xl space-y-6">
        <x-ui.page-heading title="Create job" description="Create a job listing for one of your companies." />

        <x-jobs.form :companies="$companies" />
    </div>
</x-layouts::app>
