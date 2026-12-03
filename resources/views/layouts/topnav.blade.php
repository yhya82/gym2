@php $settings = \App\Models\ApplicationSetting::current(); @endphp

<header
    class="h-16 shrink-0 flex items-center justify-between gap-3 px-4 sm:px-6 lg:px-8 bg-brand-bar text-brand-ink border-b-[3px] border-brand-edge"
>
    <!-- Left: the sidebar control, then the page title (each page passes
         its own title to the app layout component, and it is the page's h1).
         Mobile: hamburger opening the sidebar drawer. Desktop: the
         collapse chevron — via the global store, because the sidebar is a
         sibling include, not an ancestor of this header. A page without a
         title shows the gym's name instead. -->
    <div class="flex min-w-0 flex-1 items-center gap-3">
        <button @click.stop="$store.sidebar.mobileOpen = true" class="lg:hidden p-2 -ml-2 text-brand-ink" aria-label="{{ __('Open menu') }}">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <button
            type="button"
            @click="$store.sidebar.toggle()"
            :title="$store.sidebar.collapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
            :aria-label="$store.sidebar.collapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
            :aria-expanded="(! $store.sidebar.collapsed).toString()"
            aria-label="{{ __('Collapse sidebar') }}"
            class="hidden lg:flex h-10 w-10 shrink-0 items-center justify-center border border-brand-ink/25 text-brand-ink hover:bg-white/30"
        >
            {{-- Rotation follows html.sidebar-collapsed (see tailwind.config.js),
                 so it's already correct on first paint and after navigation. --}}
            <x-icon name="chevron-left" class="h-4 w-4 transition-transform sidebar-collapsed:rotate-180" aria-hidden="true" />
        </button>

        @if ($title)
            <h1 class="min-w-0 truncate text-lg font-extrabold tracking-tight text-brand-ink sm:text-xl">{{ $title }}</h1>
        @else
            <span class="min-w-0 truncate font-extrabold tracking-tight text-brand-ink">{{ $settings->application_name }}</span>
        @endif
    </div>

    <div class="flex shrink-0 items-center gap-1 sm:gap-3">
        <!-- Theme toggle — reads/writes the global Alpine store (window.js),
             not a local x-data, so it stays correct across wire:navigate. -->
        <button
            @click="$store.theme.toggle()"
            class="flex h-10 w-10 items-center justify-center border border-brand-ink/25 text-brand-ink hover:bg-white/30"
            aria-label="Toggle dark mode"
        >
            <svg x-show="!$store.theme.dark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
            <svg x-show="$store.theme.dark" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </button>

        <livewire:notification-panel />

        {{-- Account menu: who's signed in, profile, password, this device's
             theme, log out. The theme switch drives the same store as the
             moon button. --}}
        @php
            $me = auth()->user();
            $meInitials = \Illuminate\Support\Str::of($me->name)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
            $meAdmin = $me->role === \App\Enums\UserRole::Admin;
            $menuItem = 'flex min-h-[42px] w-full items-center gap-3 px-4 text-left text-sm font-semibold text-gray-800 hover:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-700';
        @endphp
        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="menu"
                    aria-label="{{ __('Account menu for :name', ['name' => $me->name]) }}"
                    :class="open && 'bg-white/35'"
                    class="flex min-h-[40px] items-center gap-2 border-l border-brand-ink/25 pl-3 pr-2 text-sm font-bold text-brand-ink hover:bg-white/30">
                <span aria-hidden="true" class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-ink/10 text-[11px] font-extrabold">{{ $meInitials }}</span>
                {{-- Name from sm up; on phones the initials stand alone, so the bar fits. --}}
                <span class="hidden max-w-[160px] truncate sm:inline">{{ $me->name }}</span>
                <svg aria-hidden="true" class="h-4 w-4 fill-current transition-transform" :class="open && 'rotate-180'" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
            </button>

            <div x-show="open" x-cloak x-transition.opacity.duration.100ms role="menu"
                 class="absolute right-0 z-50 mt-2 w-[300px] max-w-[calc(100vw-1.5rem)] border border-gray-300 border-t-[3px] border-t-indigo-500 bg-white text-gray-900 shadow-2xl dark:border-gray-600 dark:border-t-indigo-500 dark:bg-gray-800 dark:text-gray-100">
                <div class="flex items-center gap-3 p-4">
                    <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-ink text-sm font-extrabold text-indigo-400 dark:bg-indigo-400 dark:text-brand-ink">{{ $meInitials }}</span>
                    <span class="min-w-0">
                        <span class="flex items-center gap-2">
                            <b class="truncate font-extrabold">{{ $me->name }}</b>
                            <span @class([
                                'shrink-0 px-1.5 py-px text-[11px] font-extrabold',
                                'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300' => $meAdmin,
                                'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => ! $meAdmin,
                            ])>{{ $meAdmin ? __('Admin') : __('Manager') }}</span>
                        </span>
                        <span class="block truncate text-[13px] text-gray-600 dark:text-gray-400">{{ $me->email }}</span>
                    </span>
                </div>

                <div class="border-t border-gray-200 py-1.5 dark:border-gray-700">
                    <a role="menuitem" href="{{ route('profile') }}" wire:navigate @click="open = false" class="{{ $menuItem }}">
                        <x-icon name="user" class="h-[18px] w-[18px] text-gray-500 dark:text-gray-400" />{{ __('My profile') }}
                    </a>
                    <button role="menuitem" type="button" @click="open = false; Livewire.dispatch('open-change-password', { userId: null })" class="{{ $menuItem }}">
                        <x-icon name="key" class="h-[18px] w-[18px] text-gray-500 dark:text-gray-400" />{{ __('Change password') }}
                    </button>
                </div>

                <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                    <span id="menu-theme-label" class="mb-2 block text-[11px] font-bold uppercase tracking-[.08em] text-gray-500 dark:text-gray-400">{{ __('Appearance on this device') }}</span>
                    <div role="radiogroup" aria-labelledby="menu-theme-label" class="grid grid-cols-2 border border-gray-300 dark:border-gray-600">
                        <button type="button" role="radio" :aria-checked="(! $store.theme.dark).toString()" @click="$store.theme.dark && $store.theme.toggle()"
                                :class="! $store.theme.dark ? 'bg-indigo-400 text-brand-ink' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'"
                                class="min-h-[38px] text-sm font-bold">{{ __('Light') }}</button>
                        <button type="button" role="radio" :aria-checked="$store.theme.dark.toString()" @click="! $store.theme.dark && $store.theme.toggle()"
                                :class="$store.theme.dark ? 'bg-indigo-400 text-brand-ink' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'"
                                class="min-h-[38px] text-sm font-bold">{{ __('Dark') }}</button>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-200 py-1.5 dark:border-gray-700">
                    @csrf
                    <button role="menuitem" type="submit" class="flex min-h-[44px] w-full items-center gap-3 px-4 text-left text-sm font-bold text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                        <x-icon name="logout" class="h-[18px] w-[18px]" />{{ __('Log out') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
