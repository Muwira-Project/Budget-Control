<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login" class="space-y-6">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-icon name="user" class="h-5 w-5" />
                </span>
                <x-text-input wire:model="form.email" id="email" class="block h-12 w-full rounded-xl border-slate-200/90 bg-slate-50/75 pl-11 shadow-[inset_0_2px_4px_rgba(15,23,42,0.05),0_1px_0_rgba(255,255,255,0.9)] transition-all focus:bg-white focus:ring-4 focus:ring-brand-500/15 focus:shadow-[0_4px_14px_-4px_rgba(18,144,92,0.2)]" type="email" name="email" required autofocus autocomplete="username" placeholder="name@example.com" />
            </div>
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div x-data="{ show: false }">
            <x-input-label for="password" :value="__('Password')" />
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-icon name="lock-closed" class="h-5 w-5" />
                </span>
                <input
                    wire:model="form.password"
                    id="password"
                    class="block h-12 w-full rounded-xl border-slate-200/90 bg-slate-50/75 pl-11 pr-11 shadow-[inset_0_2px_4px_rgba(15,23,42,0.05),0_1px_0_rgba(255,255,255,0.9)] transition-all placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/15 focus:shadow-[0_4px_14px_-4px_rgba(18,144,92,0.2)]"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password" required autocomplete="current-password" placeholder="Enter your password" />
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-600" :aria-label="show ? 'Hide password' : 'Show password'">
                    <x-icon name="eye" x-show="!show" class="h-5 w-5" />
                    <x-icon name="eye-slash" x-show="show" x-cloak class="h-5 w-5" />
                </button>
            </div>
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <!-- Remember Me + Forgot -->
        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded-md border-slate-300 text-brand-600 shadow-[inset_0_1px_2px_rgba(15,23,42,0.08)] focus:ring-brand-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-brand-600 hover:text-brand-700 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500" href="{{ route('password.request') }}" wire:navigate>
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="h-12 w-full justify-center rounded-xl bg-gradient-to-b from-brand-500 to-brand-600 shadow-[0_5px_0_0_#0f5b3f,0_12px_20px_-6px_rgba(18,144,92,0.45),inset_0_1px_0_0_rgba(255,255,255,0.35)] transition-all duration-150 hover:-translate-y-0.5 hover:from-brand-400 hover:to-brand-600 hover:shadow-[0_6px_0_0_#0f5b3f,0_16px_24px_-6px_rgba(18,144,92,0.5),inset_0_1px_0_0_rgba(255,255,255,0.4)] active:translate-y-1 active:shadow-[0_2px_0_0_#0f5b3f,0_4px_10px_-4px_rgba(18,144,92,0.4)]">
            {{ __('Sign in') }}
        </x-primary-button>

        <p class="text-center text-xs leading-5 text-slate-400">Your access is protected and all important activities are logged for security.</p>
    </form>
</div>
