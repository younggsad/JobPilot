<x-layouts::app title="Edit Job">
    <div class="w-full max-w-2xl space-y-6">
        <x-ui.page-heading title="Edit job" description="Update your job listing details." />

        <x-jobs.form :companies="$companies" :job="$job" />
    </div>
</x-layouts::app>
