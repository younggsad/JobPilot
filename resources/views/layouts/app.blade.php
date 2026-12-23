<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="jp-main"> {{ $slot }} </flux:main>
</x-layouts::app.sidebar>
