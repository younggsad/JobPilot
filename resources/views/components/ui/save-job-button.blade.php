@props(['saved' => false])

<button
    type="button"
    aria-label="Save job"
    aria-pressed="{{ $saved ? 'true' : 'false' }}"
    data-saved="{{ $saved ? 'true' : 'false' }}"
    wire:loading.attr="disabled"
    {{
        $attributes->class([
            'jp-save-button inline-flex size-11 shrink-0 items-center justify-center rounded-full border shadow-sm disabled:opacity-60',
            'border-blue-600 bg-blue-600 text-white group-hover:bg-blue-700 dark:border-blue-300 dark:bg-blue-300 dark:text-blue-950 dark:group-hover:bg-blue-200' => $saved,
            'border-blue-200 bg-white/95 text-blue-700 hover:bg-blue-50 group-hover:bg-blue-50 dark:border-blue-400/40 dark:bg-blue-950/90 dark:text-blue-200 dark:hover:bg-blue-900 dark:group-hover:bg-blue-900' => ! $saved,
        ])
    }}
>
    <svg
        class="jp-save-icon size-5"
        viewBox="0 0 24 24"
        fill="{{ $saved ? 'currentColor' : 'none' }}"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path d="M6.75 3.75h10.5A2.25 2.25 0 0 1 19.5 6v14.25L12 15l-7.5 5.25V6a2.25 2.25 0 0 1 2.25-2.25Z" />
    </svg>
</button>
