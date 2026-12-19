@props([
    'name',
    'title' => 'Delete item?',
    'description' => 'Are you sure you want to delete this item? This action cannot be undone.',
    'icon' => 'trash',
])

<x-modals.confirm-action :name="$name" :title="$title" :description="$description" :icon="$icon" {{ $attributes }}>
    {{ $slot }}
</x-modals.confirm-action>
