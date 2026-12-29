@props(['companies', 'job' => null])

<form
    method="POST"
    action="{{ $job ? route('jobs.update', $job) : route('jobs.store') }}"
    class="space-y-6"
    x-data="{ submitting: false }"
    x-on:submit="
        if (submitting) $event.preventDefault();
        submitting = true;
    "
    x-on:pageshow.window="submitting = false"
>
    @csrf
    @if ($job)
        @method('PUT')
        <input type="hidden" name="original_company_id" value="{{ $job->company_id }}" />
        <flux:error name="original_company_id" />
    @endif

    <x-jobs.form-fields :companies="$companies" :job="$job" />

    <fieldset x-bind:disabled="submitting">
        <x-ui.form-actions
            :cancel-href="$job ? route('jobs.show', $job) : route('jobs.index')"
            :submit-label="$job ? 'Save changes' : 'Create job'"
        />
    </fieldset>
</form>
