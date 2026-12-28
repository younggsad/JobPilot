<?php

use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\JobApplicationStatusChanged;
use App\Notifications\JobApplicationSubmitted;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use App\Notifications\SupportTicketUpdated;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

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
        $notification = $this->currentUser()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        unset($this->notifications, $this->unreadCount);
    }

    /**
     * Open the record linked to a notification.
     */
    public function openNotification(string $notificationId): void
    {
        $notification = $this->currentUser()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        if ($notification->type === SupportTicketUpdated::class) {
            $ticketId = $notification->data['ticket_id'] ?? null;
            abort_if($ticketId === null, 404);
            $route = $this->currentUser()->isAdmin() ? 'admin.support.show' : 'support.show';
            $ticket = \App\Models\SupportTicket::query()->findOrFail($ticketId);
            abort_unless($this->currentUser()->isAdmin() || $ticket->user_id === $this->currentUser()->id, 403);
            $notification->markAsRead();
            unset($this->notifications, $this->unreadCount);
            $this->redirectRoute($route, ['ticket' => $ticket], navigate: true);

            return;
        }

        if (in_array($notification->type, [JobReportReviewed::class, JobRemovedByModerator::class], true)) {
            $notification->markAsRead();
            unset($this->notifications, $this->unreadCount);

            return;
        }

        $applicationId = $notification->data['application_id'] ?? null;

        abort_if($applicationId === null, 404);

        if ($notification->type === JobApplicationSubmitted::class) {
            $application = JobApplication::query()
                ->whereHas('job.company', fn ($query) => $query->where('user_id', $this->currentUser()->id))
                ->visible()
                ->find($applicationId);
            $route = 'incoming-applications.show';
        } elseif ($notification->type === JobApplicationStatusChanged::class) {
            $application = $this->currentUser()
                ->jobApplications()
                ->visible()
                ->find($applicationId);
            $route = 'applications.show';
        } else {
            $application = $this->currentUser()
                ->employerApplications()
                ->findOrFail($applicationId);
            $route = 'employer-applications.show';
        }

        if ($application === null) {
            // A visible application outside the recipient's scope still requires a 404.
            abort_if(JobApplication::query()->visible()->whereKey($applicationId)->exists(), 404);
            $this->modal('application-unavailable')->show();

            return;
        }

        $notification->markAsRead();

        unset($this->notifications, $this->unreadCount);

        $this->redirectRoute(
            $route,
            ['application' => $application],
            navigate: true
        );
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): void
    {
        $this->currentUser()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        unset($this->notifications, $this->unreadCount);
    }

    /**
     * Delete all notifications.
     */
    public function deleteAll(): void
    {
        $this->currentUser()
            ->notifications()
            ->delete();

        unset($this->notifications, $this->unreadCount);

        $this->dispatch('modal-close', name: 'clear-notifications-'.$this->getId());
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

            <flux:menu class="jp-notification-menu w-88 max-w-[calc(100vw-2rem)] lg:w-104">
                <div class="jp-notification-header sticky top-0 z-10 flex items-center justify-between gap-2 px-3 py-2">
                    <flux:heading size="sm"> Notifications </flux:heading>

                    <div class="flex items-center gap-1">
                        @if ($this->unreadCount > 0)
                            <flux:button
                                variant="subtle"
                                size="xs"
                                class="text-blue-700 dark:text-blue-200"
                                wire:click="markAllAsRead"
                            >
                                Mark all read
                            </flux:button>
                        @endif

                        @if ($this->notifications->isNotEmpty())
                            <flux:modal.trigger :name="'clear-notifications-'.$this->getId()">
                                <flux:button
                                    variant="subtle"
                                    size="xs"
                                    icon="trash"
                                    class="text-blue-700 dark:text-blue-200"
                                >
                                    Clear all
                                </flux:button>
                            </flux:modal.trigger>
                        @endif
                    </div>
                </div>

                <flux:menu.separator />

                @forelse ($this->notifications as $notification)
                    <div
                        wire:key="notification-{{ $notification->id }}"
                        class="mx-1 my-1 rounded-xl {{ $notification->read_at ? 'opacity-75' : 'bg-blue-50/80 dark:bg-blue-400/10' }}"
                    >
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1">
                                <button
                                    type="button"
                                    wire:click="openNotification('{{ $notification->id }}')"
                                    class="block w-full min-w-0 cursor-pointer rounded-xl px-3 py-3 text-left transition-colors hover:bg-blue-100/80 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-blue-500 dark:hover:bg-blue-300/15"
                                >
                                    <flux:text class="text-sm">
                                        {{ $notification->data['message'] ?? 'You have a new notification.' }}
                                    </flux:text>

                                    @if (! empty($notification->data['company_name']))
                                        <flux:text class="mt-1 text-xs text-zinc-500 dark:text-blue-200/80">
                                            {{ $notification->data['company_name'] }}
                                        </flux:text>
                                    @endif

                                    @if (! empty($notification->data['job_title']))
                                        <flux:text class="mt-1 text-xs text-zinc-500 dark:text-blue-200/80">
                                            {{ $notification->data['job_title'] }}
                                        </flux:text>
                                    @endif

                                    <flux:text class="mt-1 text-xs text-zinc-400 dark:text-blue-200/65">
                                        {{ $notification->created_at->diffForHumans() }}
                                    </flux:text>
                                </button>
                            </div>

                            @if (! $notification->read_at)
                                <flux:button
                                    variant="subtle"
                                    size="xs"
                                    class="me-2 mt-3 text-blue-700 dark:text-blue-200"
                                    wire:click="markAsRead('{{ $notification->id }}')"
                                >
                                    Mark read
                                </flux:button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-10 text-center">
                        <div class="mx-auto mb-3 flex size-11 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-400/15">
                            <flux:icon name="bell" class="size-5 text-blue-700 dark:text-blue-200" />
                        </div>

                        <flux:text class="text-sm"> No notifications yet. </flux:text>
                    </div>
                @endforelse
            </flux:menu>
        </flux:dropdown>

        <flux:modal name="application-unavailable">
            <flux:heading>Application unavailable</flux:heading>
            <flux:text>You can’t open this application right now.</flux:text>
        </flux:modal>

        <x-modals.confirm-delete
            :name="'clear-notifications-'.$this->getId()"
            title="Clear notifications?"
            description="This will permanently delete all your notifications. This action cannot be undone."
        >
            <flux:button variant="danger" icon="trash" wire:click="deleteAll" wire:loading.attr="disabled">
                Clear notifications
            </flux:button>
        </x-modals.confirm-delete>
    @endif
</div>
