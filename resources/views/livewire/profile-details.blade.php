@php
    $user = $this->user;
    $isSelf = $this->isSelf;
    $isAdminRole = $user->role === \App\Enums\UserRole::Admin;
    $roleLabel = $isAdminRole ? __('Admin') : __('Manager');
    $roleDecision = $this->roleDecision;
    $field = 'mt-1.5 block min-h-[44px] w-full border-gray-300 bg-white text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 sm:text-sm';
    $label = 'block text-sm font-semibold text-gray-800 dark:text-gray-200';
    $card = 'border border-gray-200 border-t-[3px] border-t-indigo-500 bg-white dark:border-gray-700 dark:border-t-indigo-500 dark:bg-gray-800';
    $lastLogin = $this->lastLogin ? \Illuminate\Support\Carbon::parse($this->lastLogin) : null;
    $passwordChangedAt = $this->passwordChangedAt ? \Illuminate\Support\Carbon::parse($this->passwordChangedAt) : null;
    $initials = \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $deactivate = $isSelf ? null : Gate::inspect('delete', $user);
    $needsAttention = $user->isLocked() || $user->must_change_password;

    // [label, value, sub-line]
    $row = fn (string $l, string $v, ?string $s = null) => compact('l', 'v', 's');
    $details = [
        $row(__('Name'), $user->name),
        $row(__('Email'), $user->email),
        $row(__('Phone number'), $user->phone_number_formatted ?? '—'),
        $row(__('Role'), $roleLabel, $roleDecision->denied() ? $roleDecision->message() : null),
    ];
@endphp

{{-- One view for "Your account" (/profile) and a staff profile (users.show):
     identity band, the details card (pencil top-right), and a side card —
     your sign-in & password, or the account's status when an Admin looks. --}}
<div class="space-y-5" x-data="{ confirm: null }">
    <div x-data="{ message: '' }"
         x-on:password-updated.window="message = $event.detail.message; setTimeout(() => message = '', 5000)"
         x-on:profile-updated.window="message = @js($isSelf ? __('Your details were saved.') : __('Details saved.')); setTimeout(() => message = '', 4000)">
        <div x-show="message" x-cloak role="status" x-text="message"
             class="border-l-4 border-green-700 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800 dark:bg-green-500/10 dark:text-green-300"></div>
    </div>

    {{-- Identity --}}
    <section aria-labelledby="identity-heading" @class([
        'flex flex-wrap items-center gap-5 px-6 py-5',
        $card,
        '!border-t-brand-hot' => $needsAttention,
    ])>
        <span aria-hidden="true" @class([
            'flex h-16 w-16 shrink-0 items-center justify-center rounded-full text-xl font-extrabold',
            'bg-brand-ink text-indigo-400 dark:bg-indigo-400 dark:text-brand-ink' => $isSelf,
            'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100' => ! $isSelf,
        ])>{{ $initials }}</span>

        <div class="min-w-[220px] flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="identity-heading" class="text-xl font-extrabold tracking-tight text-gray-900 dark:text-gray-100">{{ $user->name }}</h2>
                <span @class([
                    'px-2 py-0.5 text-xs font-extrabold',
                    'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300' => $isAdminRole,
                    'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => ! $isAdminRole,
                ])>{{ $roleLabel }}</span>
                @if ($user->isLocked())
                    <span class="bg-orange-100 px-2 py-0.5 text-xs font-extrabold text-orange-800 dark:bg-orange-500/15 dark:text-orange-300">{{ __('Locked') }}</span>
                @endif
                @if ($user->must_change_password)
                    <span class="bg-orange-100 px-2 py-0.5 text-xs font-extrabold text-orange-800 dark:bg-orange-500/15 dark:text-orange-300">{{ __('Must change password') }}</span>
                @endif
            </div>
            <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">{{ $user->email }}@if ($user->phone_number_formatted) · {{ $user->phone_number_formatted }}@endif</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('changePassword', $user)
                <button type="button" onclick="Livewire.dispatch('open-change-password', { userId: {{ $isSelf ? 'null' : $user->id }} })"
                        @class([
                            'inline-flex min-h-[44px] items-center gap-2 px-4 text-sm',
                            'bg-indigo-600 font-bold text-white hover:bg-indigo-700' => $isSelf,
                            'border border-gray-300 bg-white font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700' => ! $isSelf,
                        ])>
                    <x-icon name="key" class="h-[17px] w-[17px]" />
                    {{ __('Change password') }}
                </button>
            @endcan
            @if ($deactivate?->allowed())
                <button type="button" @click="confirm = 'deactivate'" class="min-h-[44px] border border-red-200 bg-white px-4 text-sm font-bold text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-red-500/10">{{ __('Deactivate…') }}</button>
            @endif
        </div>
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-5">
        {{-- Details (pencil top-right) --}}
        <section aria-labelledby="details-heading" class="{{ $card }} lg:col-span-3">
            <div class="flex items-center justify-between gap-3 px-6 pb-1.5 pt-5">
                <div class="flex items-center gap-2.5">
                    <h3 id="details-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ $isSelf ? __('My details') : __('User details') }}</h3>
                    @if ($editing)
                        <span class="bg-indigo-100 px-2 py-0.5 text-xs font-bold text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300">{{ __('Editing') }}</span>
                    @endif
                </div>
                @if ($this->canEdit)
                    <button type="button" wire:click="{{ $editing ? 'cancelEditing' : 'startEditing' }}"
                            aria-label="{{ $editing ? __('Stop editing details') : __('Edit details') }}"
                            title="{{ $editing ? __('Stop editing') : __('Edit details') }}"
                            aria-pressed="{{ $editing ? 'true' : 'false' }}"
                            @class([
                                'flex h-10 w-10 shrink-0 items-center justify-center border',
                                'border-indigo-500 bg-indigo-50 text-gray-900 dark:bg-indigo-500/15 dark:text-gray-100' => $editing,
                                'border-gray-300 bg-white text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700' => ! $editing,
                            ])>
                        <x-icon name="pencil" class="h-[17px] w-[17px]" stroke-width="2" />
                    </button>
                @endif
            </div>

            @if ($editing)
                <form wire:submit="save" class="px-6 pb-6 pt-2">
                    <p class="text-xs text-gray-600 dark:text-gray-400"><span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span> {{ __('Required') }}</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="pd-name" class="{{ $label }}">{{ __('Name') }} <span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span></label>
                            <input id="pd-name" required aria-required="true" type="text" wire:model="name" autocomplete="name" class="{{ $field }}">
                            @error('name') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pd-email" class="{{ $label }}">{{ __('Email') }} <span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span></label>
                            <input id="pd-email" required aria-required="true" type="email" wire:model="email" autocomplete="email" class="{{ $field }}">
                            @error('email') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pd-phone" class="{{ $label }}">{{ __('Phone number') }} <span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span></label>
                            <input id="pd-phone" required aria-required="true" type="tel" wire:model="phone_number" placeholder="835190199" autocomplete="tel" class="{{ $field }}">
                            @error('phone_number') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            @if ($roleDecision->allowed())
                                <label for="pd-role" class="{{ $label }}">{{ __('Role') }}</label>
                                <select id="pd-role" wire:model="role" class="{{ $field }} sm:max-w-xs">
                                    <option value="receptionist">{{ __('Manager') }}</option>
                                    <option value="admin">{{ __('Admin') }}</option>
                                </select>
                            @else
                                <span class="{{ $label }}">{{ __('Role') }}</span>
                                <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $roleLabel }} <span class="text-gray-600 dark:text-gray-400">· {{ $roleDecision->message() }}</span></p>
                            @endif
                            @error('role') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" wire:click="cancelEditing" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                        <button type="submit" wire:loading.attr="disabled" class="min-h-[44px] bg-indigo-600 px-5 text-sm font-bold text-white hover:bg-indigo-700 disabled:opacity-50">{{ __('Save changes') }}</button>
                    </div>
                </form>
            @else
                <dl class="px-6 pb-5">
                    @foreach ($details as $d)
                        <div class="flex justify-between gap-4 border-t border-gray-200 py-3 first:border-t-0 dark:border-gray-700">
                            <dt class="text-sm text-gray-600 dark:text-gray-400">{{ $d['l'] }}</dt>
                            <dd class="min-w-0 text-right">
                                <span class="block truncate text-sm font-semibold text-gray-900 dark:text-gray-100" title="{{ $d['v'] }}">{{ $d['v'] }}</span>
                                @if ($d['s'])<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $d['s'] }}</span>@endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </section>

        {{-- Side card --}}
        <section aria-labelledby="side-heading" @class([$card, 'lg:col-span-2', '!border-t-brand-hot' => ! $isSelf && $needsAttention])>
            <h3 id="side-heading" class="px-6 pb-1.5 pt-5 text-base font-extrabold text-gray-900 dark:text-gray-100">{{ $isSelf ? __('Sign-in & password') : __('Account status') }}</h3>
            <dl class="px-6 pb-5 text-sm">
                @unless ($isSelf)
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-gray-600 dark:text-gray-400">{{ __('Sign-in') }}</dt>
                        <dd class="text-right">
                            <span @class([
                                'inline-block px-2 py-0.5 text-xs font-extrabold',
                                'bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300' => $user->isLocked(),
                                'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300' => ! $user->isLocked(),
                            ])>{{ $user->isLocked() ? __('Locked until :time', ['time' => $user->locked_until->format('H:i')]) : __('Active') }}</span>
                            @if ($user->isLocked())
                                <a href="{{ route('settings.security', ['tab' => 'locked']) }}" wire:navigate class="mt-1 block text-xs font-semibold text-indigo-700 hover:underline dark:text-indigo-300">{{ __('Unlock in Security Center') }} →</a>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-gray-200 py-3 dark:border-gray-700">
                        <dt class="text-gray-600 dark:text-gray-400">{{ __('Failed attempts') }}</dt>
                        <dd class="font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $user->failed_login_attempts }}</dd>
                    </div>
                @endunless
                <div @class(['flex justify-between gap-4 py-3', 'border-t border-gray-200 dark:border-gray-700' => ! $isSelf])>
                    <dt class="text-gray-600 dark:text-gray-400">{{ __('Password') }}</dt>
                    <dd class="text-right">
                        @if ($user->must_change_password)
                            <span class="block font-semibold text-orange-800 dark:text-orange-300">{{ __('Must change at next login') }}</span>
                        @endif
                        <span @class(['block', 'font-semibold text-gray-900 dark:text-gray-100' => ! $user->must_change_password, 'text-xs text-gray-500 dark:text-gray-400' => $user->must_change_password])>
                            {{ $passwordChangedAt ? __('Last changed :when', ['when' => $passwordChangedAt->diffForHumans()]) : __('No change recorded yet') }}
                        </span>
                    </dd>
                </div>
                <div class="flex justify-between gap-4 border-t border-gray-200 py-3 dark:border-gray-700">
                    <dt class="text-gray-600 dark:text-gray-400">{{ $isSelf ? __('Last login before this one') : __('Last login') }}</dt>
                    <dd class="text-right">
                        <span class="block font-semibold text-gray-900 dark:text-gray-100">{{ $lastLogin ? $lastLogin->diffForHumans() : __('None recorded') }}</span>
                        @if ($lastLogin)<span class="block text-xs text-gray-500 dark:text-gray-400">{{ $lastLogin->format('j M Y, H:i') }}</span>@endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4 border-t border-gray-200 py-3 dark:border-gray-700">
                    <dt class="text-gray-600 dark:text-gray-400">{{ __('Account created') }}</dt>
                    <dd class="font-semibold text-gray-900 dark:text-gray-100">{{ $user->created_at?->format('j M Y') }}</dd>
                </div>
            </dl>
        </section>
    </div>

    @if ($deactivate?->allowed())
        <x-list.confirm key="deactivate" :action="route('users.destroy', $user)"
                        :title="__('Deactivate :name?', ['name' => $user->name])" :cta="__('Deactivate')"
                        :note="__('Their past actions stay in the audit log.')">
            {{ __('They’re signed out straight away and can’t log in again.') }}
        </x-list.confirm>
    @endif
</div>
