
<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app'), Title('Dashboard')] class extends Component {}; ?>

<div class="w-full space-y-6">
    <div>
        <flux:heading size="xl">Dashboard</flux:heading>
        <flux:text class="mt-1">
            Welcome to JobPilot. Manage your job search in one place.
        </flux:text>
    </div>
</div>
