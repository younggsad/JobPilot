<?php

use App\Concerns\ProfileValidationRules;
/* @chisel-email-verification */
use App\Models\EmployerApplication;
/* @end-chisel-email-verification */
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /* @chisel-email-verification */
    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
    /* @end-chisel-email-verification */

    #[Computed]
    public function latestEmployerApplication(): ?EmployerApplication
    {
        return Auth::user()
            ->employerApplications()
            ->latest()
            ->first();
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        @if ($this->latestEmployerApplication)
            <div class="mb-6 space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between gap-4">
                    <flux:heading size="lg"> Employer application </flux:heading>

                    @php
                        $status = $this->latestEmployerApplication->status;
                    @endphp

                    @if ($status === \App\Enums\EmployerApplicationStatus::Pending)
                        <flux:badge color="yellow">Pending review</flux:badge>
                    @elseif ($status === \App\Enums\EmployerApplicationStatus::Approved)
                        <flux:badge color="green">Approved</flux:badge>
                    @else
                        <flux:badge color="red">Rejected</flux:badge>
                    @endif
                </div>

                <div class="flex flex-col gap-4">
                    <div>
                        <flux:text class="font-medium">
                            {{ $this->latestEmployerApplication->company_name }}
                        </flux:text>
                    </div>

                    @if ($this->latestEmployerApplication->company_website)
                        <div>
                            <flux:link
                                href="{{ $this->latestEmployerApplication->company_website }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {{ $this->latestEmployerApplication->company_website }}
                            </flux:link>
                        </div>
                    @endif

                    @if ($this->latestEmployerApplication->description)
                        <div>
                            <flux:text> {{ $this->latestEmployerApplication->description }} </flux:text>
                        </div>
                    @endif
                </div>

                @if ($status === \App\Enums\EmployerApplicationStatus::Rejected && $this->latestEmployerApplication->rejection_reason)
                    <div class="rounded-lg bg-red-50 p-3 dark:bg-red-950">
                        <flux:text class="font-medium">Rejection reason</flux:text>
                        <flux:text>{{ $this->latestEmployerApplication->rejection_reason }}</flux:text>
                    </div>
                @endif

                @if ($status === \App\Enums\EmployerApplicationStatus::Pending)
                    <flux:text class="text-zinc-500 dark:text-zinc-400" size="sm">
                        Your application is waiting for verification. You will receive a notification when its status
                        changes.
                    </flux:text>
                @endif
            </div>
        @endif
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                {{-- @chisel-email-verification --}}
                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link
                                class="cursor-pointer text-sm"
                                wire:click.prevent="resendVerificationNotification"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="!dark:text-green-400 mt-2 font-medium text-green-600!">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
                {{-- @end-chisel-email-verification --}}
            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>
            </div>
        </form>

        {{-- @chisel-email-verification --}}
        @if ($this->showDeleteUser)
            {{-- @end-chisel-email-verification --}}
            <livewire:pages::settings.delete-user-form />
            {{-- @chisel-email-verification --}}
        @endif
        {{-- @end-chisel-email-verification --}}
    </x-pages::settings.layout>
</section>
