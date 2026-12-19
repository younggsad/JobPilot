<?php

use App\Enums\JobStatus;
use App\Models\Job;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.guest'), Title('Job Details')] class extends Component
{
    #[Locked]
    public Job $job;

    public function mount(Job $job): void
    {
        abort_unless($job->status === JobStatus::Published, 404);

        $this->job = $job->load('company');
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.back-link :href="route('careers.index')">Back to careers</x-ui.back-link>

    <x-jobs.details :job="$job" />
</div>
