<x-app-layout :title="__('Users')">
    <div class="space-y-4" x-data="{ showCreate: {{ $errors->hasAny(['name', 'email', 'phone_number', 'password', 'role']) ? 'true' : 'false' }}, editing: null, confirm: null }">
        <x-page-intro :heading="__('Staff accounts')" :description="__('Who can sign in and their role. Only Admins can add or deactivate staff.')">
            <button type="button" @click="showCreate = ! showCreate" class="inline-flex min-h-[44px] items-center gap-2 bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('Add user') }}
            </button>
        </x-page-intro>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-list.search :action="route('users.index')" :placeholder="__('Search by name or email…')" :keep="['role' => $role === 'all' ? null : $role]" />
            <x-list.chips param="role" :current="$role" :label="__('Filter by role')" :chips="[
                'all' => [__('All'), $counts['all']],
                'admin' => [__('Admins'), $counts['admin']],
                'receptionist' => [__('Managers'), $counts['receptionist']],
            ]" />
        </div>

        <x-slide-over title="{{ __('New User') }}">
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf
                <p class="text-xs text-gray-500 dark:text-gray-400"><span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span> {{ __('Required') }}</p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Name') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                    <input type="text" name="name" required aria-required="true" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Email') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                    <input type="email" name="email" required aria-required="true" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('email') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Phone Number') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                    <input type="text" name="phone_number" required aria-required="true" placeholder="835190199" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('phone_number') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                {{-- Local Alpine state only drives the live checklist and the
                     "don't match" hint; the server validates on submit. --}}
                <div x-data="{ password: '', confirmation: '' }" class="space-y-4">
                    <div>
                        <label for="new-user-password" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Password') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                        <input id="new-user-password" required aria-required="true" type="password" name="password" x-model="password" autocomplete="new-password" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('password') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        <x-password-requirements value="password" class="mt-2" />
                    </div>
                    <div>
                        <label for="new-user-password-confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Confirm password') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                        <input id="new-user-password-confirmation" required aria-required="true" type="password" name="password_confirmation" x-model="confirmation" autocomplete="new-password" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <p x-show="confirmation && password !== confirmation" x-cloak class="mt-1 text-sm text-red-600 dark:text-red-400">{{ __("The passwords don't match.") }}</p>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Role') }}</label>
                    <select name="role" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="receptionist">{{ __('Manager') }}</option>
                        <option value="admin">{{ __('Admin') }}</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <button type="submit" class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-500">{{ __('Create User') }}</button>
                </div>
            </form>
        </x-slide-over>

        <x-list.table :label="__('Users')" actions min="720px"
            :columns="[['label' => __('Name'), 'w' => '1.4fr'], ['label' => __('Email'), 'w' => '1.7fr'], ['label' => __('Phone'), 'w' => '1.2fr'], ['label' => __('Role'), 'w' => '.9fr']]"
            :empty="request('search') || $role !== 'all' ? __('No users match this search or role.') : __('No users found.')">
            @foreach ($users as $user)
                @php
                    $isSelf = $user->id === auth()->id();
                    // UserPolicy::delete says why not (yourself, the last Admin).
                    $deactivate = Gate::inspect('delete', $user);
                @endphp
                <x-list.row>
                    <x-list.cell primary>
                        {{-- The name is the way into a user's profile (users.show). --}}
                        <a href="{{ route('users.show', $user) }}" wire:navigate class="font-semibold text-gray-900 hover:text-indigo-700 dark:text-gray-100 dark:hover:text-indigo-300">{{ $user->name }}</a>
                        @if ($isSelf)
                            <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">({{ __('you') }})</span>
                        @endif
                        @if ($user->isLocked())
                            <span class="mt-0.5 block text-xs font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Locked · :count failed logins', ['count' => $user->failed_login_attempts]) }}</span>
                        @endif
                    </x-list.cell>
                    <x-list.cell :label="__('Email')" class="truncate text-gray-700 dark:text-gray-200">{{ $user->email }}</x-list.cell>
                    <x-list.cell :label="__('Phone')" class="whitespace-nowrap text-gray-700 dark:text-gray-200">{{ $user->phone_number_formatted ?? '—' }}</x-list.cell>
                    <x-list.cell :label="__('Role')">
                        <span @class([
                            'inline-block px-2 py-0.5 text-xs font-bold',
                            'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300' => $user->role->value === 'admin',
                            'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => $user->role->value !== 'admin',
                        ])>{{ $user->role->value === 'receptionist' ? __('Manager') : __('Admin') }}</span>
                    </x-list.cell>
                    <x-list.cell actions>
                        <x-row-menu :label="__('Actions for :name', ['name' => $user->name])">
                            <x-row-menu.item :href="$isSelf ? route('profile') : route('users.show', $user)" wire:navigate>{{ __('View profile') }}</x-row-menu.item>
                            <x-row-menu.item x-on:click="editing = {{ $user->id }}">{{ __('Edit details') }}</x-row-menu.item>
                            @can('changePassword', $user)
                                <x-row-menu.item x-on:click="Livewire.dispatch('open-change-password', { userId: {{ $isSelf ? 'null' : $user->id }} })">{{ __('Change password') }}</x-row-menu.item>
                            @endcan
                            <x-row-menu.divider />
                            @if ($deactivate->allowed())
                                <x-row-menu.item danger x-on:click="confirm = {{ $user->id }}">{{ __('Deactivate…') }}</x-row-menu.item>
                            @else
                                <div role="menuitem" aria-disabled="true" class="px-4 py-2 text-sm">
                                    <span class="block font-semibold text-gray-400 dark:text-gray-500">{{ __('Deactivate') }}</span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $deactivate->message() }}</span>
                                </div>
                            @endif
                        </x-row-menu>
                    </x-list.cell>
                </x-list.row>

                @if ($deactivate->allowed())
                    <x-list.confirm :key="$user->id" :action="route('users.destroy', $user)"
                                    :title="__('Deactivate :name?', ['name' => $user->name])" :cta="__('Deactivate')"
                                    :note="__('Their past actions stay in the audit log.')">
                        {{ __('They’re signed out straight away and can’t log in again.') }}
                    </x-list.confirm>
                @endif
            @endforeach
        </x-list.table>

        {{ $users->links() }}

        {{-- One slide-over per row, each gated on its own row id rather than
             the shared `showCreate` the New User panel uses — a fixed-position
             overlay works from anywhere in the DOM, so these sit after the
             table instead of nested inside it. --}}
        @foreach ($users as $user)
            <x-slide-over
                title="{{ __('Edit :name', ['name' => $user->name]) }}"
                show="editing === {{ $user->id }}"
                close="editing = null"
            >
                <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <p class="text-xs text-gray-500 dark:text-gray-400"><span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span> {{ __('Required') }}</p>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Name') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                        <input type="text" name="name" required aria-required="true" value="{{ $user->name }}" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Email') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                        <input type="email" name="email" required aria-required="true" value="{{ $user->email }}" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('email') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Phone Number') }} <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                        <input type="text" name="phone_number" required aria-required="true" value="{{ $user->phone_number }}" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('phone_number') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    @php $roleDecision = Gate::inspect('changeRole', $user); @endphp
                    <div>
                        <label for="role-{{ $user->id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Role') }}</label>
                        {{-- Disabled (and so not submitted) when UserPolicy::changeRole
                             says no; UserController::update re-checks regardless. --}}
                        <select id="role-{{ $user->id }}" name="role" @disabled($roleDecision->denied())
                                @if ($roleDecision->denied()) aria-describedby="role-note-{{ $user->id }}" @endif
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100 disabled:text-gray-500 dark:disabled:bg-gray-800">
                            <option value="receptionist" @selected($user->role->value === 'receptionist')>{{ __('Manager') }}</option>
                            <option value="admin" @selected($user->role->value === 'admin')>{{ __('Admin') }}</option>
                        </select>
                        @if ($roleDecision->denied())
                            <p id="role-note-{{ $user->id }}" class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $roleDecision->message() }}</p>
                        @endif
                        @error('role') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('To change this user\'s password, use "Change password" in the list.') }}</p>
                    <div>
                        <button type="submit" class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-500">{{ __('Save Changes') }}</button>
                    </div>
                </form>
            </x-slide-over>
        @endforeach
    </div>

    <livewire:change-password-modal />

    <div x-data="{ message: '' }" x-on:password-updated.window="message = $event.detail.message; setTimeout(() => message = '', 5000)"
         class="fixed bottom-4 right-4 z-50 max-w-sm">
        <div x-show="message" x-cloak x-transition role="status" x-text="message"
             class="rounded-md bg-green-50 dark:bg-green-900 border border-green-200 dark:border-green-700 px-4 py-3 text-sm text-green-800 dark:text-green-200 shadow-lg"></div>
    </div>
</x-app-layout>
