@props([
    'name',
    'title' => 'Delete item?',
    'description' => 'Are you sure you want to delete this item? This action cannot be undone.',
    'icon' => 'trash',
])

<flux:modal :name="$name" class="min-w-88">
    <div class="space-y-6">
        <div class="flex items-start gap-3">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-500/10">
                <flux:icon :name="$icon" class="size-5 text-red-600 dark:text-red-400" />
            </div>

            <div>
                <flux:heading size="lg"> {{ $title }} </flux:heading>

                <flux:text class="mt-2"> {{ $description }} </flux:text>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close>
                <flux:button
                    variant="filled"
                    icon="x-mark"
                    class="bg-white! text-black! hover:bg-gray-100! dark:bg-white! dark:text-black! dark:hover:bg-gray-200!"
                >
                    Cancel
                </flux:button>
            </flux:modal.close>

            {{ $slot }}
        </div>
    </div>
</flux:modal>
