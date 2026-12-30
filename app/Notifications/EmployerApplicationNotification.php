<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

abstract class EmployerApplicationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        // Only a shared database connection can roll back both queued channels with the application.
        $queue = config('queue.default');
        $connection = config("queue.connections.$queue.connection") ?? config('database.default');

        if (config("queue.connections.$queue.driver") === 'database' && $connection === config('database.default')) {
            $this->beforeCommit();
        } else {
            $this->afterCommit();
        }
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }
}
