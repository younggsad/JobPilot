<?php

use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Get the latest notifications for the authenticated user.
     */
    #[Computed]
    public function notifications()
    {
        return auth()->user()?->notifications()
            ->latest()
            ->limit(10)
            ->get() ?? collect();
    }

    /**
     * Get the number of unread notifications.
     */
    #[Computed]
    public function unreadCount(): int
    {
        return auth()->user()?->unreadNotifications()->count() ?? 0;
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(string $notificationId): void
    {
        $notification = auth()->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        unset($this->notifications, $this->unreadCount);
    }

    /**
     * Open the employer application linked to a notification.
     */
    public function openApplication(string $notificationId): void
    {
        $notification = auth()->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $applicationId = $notification->data['application_id'] ?? null;

        abort_if($applicationId === null, 404);

        $application = auth()->user()
            ->employerApplications()
            ->findOrFail($applicationId);

        $notification->markAsRead();

        unset($this->notifications, $this->unreadCount);

        $this->redirectRoute(
            'employer-applications.show',
            ['application' => $application],
            navigate: true
        );
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): void
    {
        auth()->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        unset($this->notifications, $this->unreadCount);
    }

    /**
     * Delete all notifications.
     */
    public function deleteAll(): void
    {
        auth()->user()
            ->notifications()
            ->delete();

        unset($this->notifications, $this->unreadCount);
    }
};
?>

<div>
    @if (auth()->check())
        <flux:dropdown position="bottom" align="end">
            <flux:button variant="ghost" icon="bell" class="relative" aria-label="Notifications">
                @if ($this->unreadCount > 0)
                    <flux:badge color="red" size="sm" class="absolute -top-1 -right-1">
                        {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
                    </flux:badge>
                @endif
            </flux:button>

            <flux:menu class="w-80 max-w-[calc(100vw-2rem)]">
                <div class="flex items-center justify-between px-2 py-1.5">
                    <flux:heading size="sm"> Notifications </flux:heading>

                    <div class="flex items-center gap-1">
                        @if ($this->unreadCount > 0)
                            <flux:button variant="subtle" size="xs" wire:click="markAllAsRead">
                                Mark all read
                            </flux:button>
                        @endif

                        @if ($this->notifications->isNotEmpty())
                            <flux:button variant="subtle" size="xs" icon="trash" wire:click="deleteAll">
                                Clear all
                            </flux:button>
                        @endif
                    </div>
                </div>

                <flux:menu.separator />

                @forelse ($this->notifications as $notification)
                    <div
                        wire:key="notification-{{ $notification->id }}"
                        class="px-2 py-3 {{ $notification->read_at ? 'opacity-60' : 'bg-zinc-50 dark:bg-zinc-800' }}"
                    >
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1">
                                <button
                                    type="button"
                                    wire:click="openApplication('{{ $notification->id }}')"
                                    class="min-w-0 flex-1 text-left"
                                >
                                    <flux:text class="text-sm">
                                        {{ $notification->data['message'] ?? 'You have a new notification.' }}
                                    </flux:text>

                                    @if (! empty($notification->data['company_name']))
                                        <flux:text class="mt-1 text-xs text-zinc-500">
                                            {{ $notification->data['company_name'] }}
                                        </flux:text>
                                    @endif

                                    <flux:text class="mt-1 text-xs text-zinc-400">
                                        {{ $notification->created_at->diffForHumans() }}
                                    </flux:text>
                                </button>
                            </div>

                            @if (! $notification->read_at)
                                <flux:button
                                    variant="subtle"
                                    size="xs"
                                    wire:click="markAsRead('{{ $notification->id }}')"
                                >
                                    Mark read
                                </flux:button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center">
                        <flux:icon name="bell" class="mx-auto mb-2 size-6 text-zinc-400" />

                        <flux:text class="text-sm text-zinc-500"> No notifications yet. </flux:text>
                    </div>
                @endforelse
            </flux:menu>
        </flux:dropdown>
    @endif
</div>
