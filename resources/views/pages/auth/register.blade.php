<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-4">
        <x-auth-header
            :title="__('Create an account')"
            :description="__('Enter your details below to create your account')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form
            method="POST"
            action="{{ route('register.store') }}"
            class="flex flex-col gap-4"
            x-data="{ accountType: @js(old('role', 'employee')) }"
        >
            @csrf
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Account Type -->
            <div class="flex flex-col gap-2">
                <flux:label>Account type</flux:label>

                <div class="grid gap-2 sm:grid-cols-2">
                    <label class="jp-panel flex cursor-pointer items-start gap-3 rounded-2xl p-3">
                        <input
                            type="radio"
                            name="role"
                            value="employee"
                            x-model="accountType"
                            class="mt-1 accent-blue-600"
                            @checked(old('role', 'employee') === 'employee')
                        />

                        <div>
                            <div class="font-medium">I'm looking for a job</div>
                            <div class="text-sm text-zinc-500 dark:text-slate-300">
                                Find job opportunities and apply for positions.
                            </div>
                        </div>
                    </label>

                    <label class="jp-panel flex cursor-pointer items-start gap-3 rounded-2xl p-3">
                        <input
                            type="radio"
                            name="role"
                            value="employer"
                            x-model="accountType"
                            class="mt-1 accent-blue-600"
                            @checked(old('role') === 'employer')
                        />

                        <div>
                            <div class="font-medium">I'm hiring</div>
                            <div class="text-sm text-zinc-500 dark:text-slate-300">
                                Create company profiles and publish job listings.
                            </div>
                        </div>
                    </label>
                </div>

                @error('role')
                    <flux:text color="red" size="sm">{{ $message }}</flux:text>
                @enderror
            </div>

            <!-- Company Information -->
            <div x-show="accountType === 'employer'" x-cloak class="flex flex-col gap-4">
                <flux:heading size="lg">Company information</flux:heading>

                <flux:input
                    name="company_name"
                    label="Company name"
                    :value="old('company_name')"
                    type="text"
                    x-bind:required="accountType === 'employer'"
                />

                <flux:input
                    name="company_website"
                    label="Company website"
                    :value="old('company_website')"
                    type="url"
                    placeholder="https://example.com"
                />

                <flux:textarea
                    name="description"
                    label="Company description"
                    rows="3"
                    placeholder="Tell us about your company"
                >{{ old('description') }}</flux:textarea>
            </div>

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Create account') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 text-center text-sm text-zinc-600 rtl:space-x-reverse dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
