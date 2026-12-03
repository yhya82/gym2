@php
    $field = 'mt-1.5 block min-h-[44px] w-full border-gray-300 bg-white text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 sm:text-sm';
@endphp

<div>
    <x-modal name="change-password" maxWidth="md" focusable>
        <form wire:submit="save" class="space-y-4 p-6">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-gray-900 dark:text-gray-100">
                    {{ $isSelf ? __('Change your password') : __('Change password for :name', ['name' => $userName]) }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    @if ($isSelf)
                        {{ __('You’ll stay signed in on this device.') }}
                    @else
                        {{ __('They will be asked to choose their own new password the next time they log in.') }}
                    @endif
                </p>
            </div>

            <div>
                <label for="cp-password" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('New password') }}</label>
                <input id="cp-password" type="password" wire:model="password" autocomplete="new-password"
                       aria-describedby="cp-requirements @error('password') cp-password-error @enderror"
                       @class([$field, '!border-2 !border-red-700 !bg-red-50 dark:!bg-red-500/10' => $errors->has('password')])>
                @error('password')
                    <p id="cp-password-error" class="mt-1 text-sm font-semibold text-red-700 dark:text-red-400">{{ $message }}</p>
                @enderror
                <x-password-requirements id="cp-requirements" value="$wire.password" class="mt-2 bg-gray-100 px-3 py-2.5 dark:bg-gray-900/50" />
            </div>

            <div>
                <label for="cp-password-confirmation" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Confirm password') }}</label>
                <input id="cp-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password"
                       class="{{ $field }}"
                       x-bind:class="$wire.password_confirmation && $wire.password !== $wire.password_confirmation && '!border-2 !border-red-700'">
                {{-- Instant feedback while typing; the server's "confirmed" rule is still the real check. --}}
                <p x-show="$wire.password_confirmation && $wire.password !== $wire.password_confirmation" x-cloak
                   class="mt-1 text-sm font-semibold text-red-700 dark:text-red-400">{{ __("The passwords don't match.") }}</p>
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Rules come from Settings › Security Center › Password policy.') }}</p>

            <div class="flex justify-end gap-2 pt-1">
                <button type="button" x-on:click="$dispatch('close-modal', 'change-password')"
                        class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" wire:loading.attr="disabled"
                        class="min-h-[44px] bg-indigo-600 px-5 text-sm font-bold text-white hover:bg-indigo-700 disabled:opacity-50">
                    {{ __('Change password') }}
                </button>
            </div>
        </form>
    </x-modal>
</div>
