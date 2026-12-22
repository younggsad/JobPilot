<?php

use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app'), Title('Candidate Profile')] class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $city = '';

    public string $contact_details = '';

    public string $experience_summary = '';

    public string $skills = '';

    public string $resume_text = '';

    public $resumeUpload = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->city = $user->city ?? '';
        $this->contact_details = $user->contact_details ?? '';
        $this->experience_summary = $user->experience_summary ?? '';
        $this->skills = $user->skills ?? '';
        $this->resume_text = $user->resume_text ?? '';
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'contact_details' => ['nullable', 'string', 'max:255'],
            'experience_summary' => ['nullable', 'string', 'max:5000'],
            'skills' => ['nullable', 'string', 'max:5000'],
            'resume_text' => ['nullable', 'string', 'max:20000'],
            'resumeUpload' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $user = auth()->user();
        $oldPath = $user->resume_path;
        $newPath = $this->resumeUpload?->store('resumes', 'local');

        $user->forceFill([
            'name' => $data['name'],
            'city' => $data['city'] ?: null,
            'contact_details' => $data['contact_details'] ?: null,
            'experience_summary' => $data['experience_summary'] ?: null,
            'skills' => $data['skills'] ?: null,
            'resume_text' => $data['resume_text'] ?: null,
            'resume_path' => $newPath ?: $oldPath,
        ])->save();

        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->resumeUpload = null;
        session()->flash('success', 'Candidate profile saved.');
    }

    public function deleteResume(): void
    {
        $user = auth()->user();
        $path = $user->resume_path;
        $user->forceFill(['resume_path' => null])->save();

        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}; ?>

<div class="w-full max-w-3xl space-y-6">
    <x-ui.page-heading
        title="Candidate Profile"
        description="Keep your details and resume current for employers you apply to."
    />
    <x-ui.panel>
        <form wire:submit="save" class="space-y-5">
            <flux:input wire:model="name" label="Name" required />
            <flux:input wire:model="city" label="City" />
            <flux:input wire:model="contact_details" label="Contact details" />
            <flux:textarea wire:model="experience_summary" label="Experience summary" rows="4" />
            <flux:textarea wire:model="skills" label="Skills" rows="3" />
            <flux:textarea wire:model="resume_text" label="Resume" rows="8" />
            <flux:input
                wire:model="resumeUpload"
                type="file"
                accept=".pdf,application/pdf"
                label="Resume PDF (up to 5 MB)"
            />
            @error('resumeUpload')
                <flux:text color="red">{{ $message }}</flux:text>
            @enderror
            <flux:button type="submit" variant="primary">Save profile</flux:button>
        </form>
    </x-ui.panel>

    @if (auth()->user()->resume_path)
        <x-ui.panel class="flex flex-wrap items-center justify-between gap-3">
            <flux:button :href="route('resumes.download', auth()->user())">View PDF</flux:button>
            <flux:button wire:click="deleteResume" variant="danger">Delete PDF</flux:button>
        </x-ui.panel>
    @endif
</div>
