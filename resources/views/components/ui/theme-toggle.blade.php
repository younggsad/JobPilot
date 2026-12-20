<button
    type="button"
    class="jp-glass jp-theme-toggle fixed right-7 bottom-10 z-50 flex size-13 items-center justify-center rounded-full text-blue-700 dark:text-blue-100"
    aria-label="Toggle color theme"
    title="Toggle color theme"
    x-data
    x-on:click="$flux.appearance = document.documentElement.classList.contains('dark') ? 'light' : 'dark'"
>
    <flux:icon name="moon" class="size-5 dark:hidden" />
    <flux:icon name="sun" class="hidden size-5 dark:block" />
</button>
