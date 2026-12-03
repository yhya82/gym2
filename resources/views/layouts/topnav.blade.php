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

    <x-dropdown align="right" width="48">
        <x-slot name="trigger">
            <button aria-label="{{ __('Account menu for :name', ['name' => auth()->user()->name]) }}" class="flex min-h-[40px] items-center gap-2 border-l border-brand-ink/25 pl-3 pr-2 text-sm font-semibold text-brand-ink hover:bg-white/30">
                {{-- Name from sm up; on phones the initials stand in, so the bar fits. --}}
                <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                <span aria-hidden="true" class="sm:hidden flex h-7 w-7 items-center justify-center rounded-full bg-brand-ink/10 text-xs font-bold">{{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') }}</span>
                <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>
        </x-slot>

        <x-slot name="content">
            <x-dropdown-link :href="route('profile')" wire:navigate>{{ __('Profile') }}</x-dropdown-link>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none">
                    {{ __('Log Out') }}
                </button>
            </form>
        </x-slot>
    </x-dropdown>
    </div>
</header>
