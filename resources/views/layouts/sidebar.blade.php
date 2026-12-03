@php
$settings = \App\Models\ApplicationSetting::current();
$user = auth()->user();
$isAdmin = $user->role === \App\Enums\UserRole::Admin;
$logoUrl = \App\Models\ApplicationSetting::urlFor($settings->logo);
$initial = mb_strtoupper(mb_substr($settings->application_name, 0, 1));
$userInitials = \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

// Members needing renewal: the same cached count the dashboard shows
// (cleared by the membership listeners whenever it changes).
$expired = \Illuminate\Support\Facades\Cache::remember('dashboard.expired_members', now()->addMinutes(10), fn () => \App\Models\Member::expired()->count());

// Grouped navigation; Receptionists see only what they can open.
$groups = array_filter([
    __('Overview') => [
        ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'dashboard', 'label' => __('Dashboard')],
    ],
    __('Front desk') => array_values(array_filter([
        ['route' => 'members.index', 'match' => 'members.*', 'icon' => 'members', 'label' => __('Members'), 'badge' => $expired],
        $isAdmin ? ['route' => 'payments.index', 'match' => 'payments.*', 'icon' => 'payments', 'label' => __('Payments')] : null,
    ])),
    __('Business') => $isAdmin ? [
        ['route' => 'plans.index', 'match' => 'plans.*', 'icon' => 'plans', 'label' => __('Plans')],
        ['route' => 'expenses.index', 'match' => 'expenses.*', 'icon' => 'expenses', 'label' => __('Expenses')],
    ] : [],
    __('Admin') => $isAdmin ? [
        ['route' => 'users.index', 'match' => 'users.*', 'icon' => 'users', 'label' => __('Users')],
        ['route' => 'audit-logs.index', 'match' => 'audit-logs.*', 'icon' => 'audit', 'label' => __('Audit Log')],
        ['route' => 'settings.show', 'match' => 'settings.*', 'icon' => 'settings', 'label' => __('Settings')],
    ] : [],
]);
@endphp

{{-- Follows the theme: white in light mode, near-black in dark mode; the
     layout is the same in both. Collapsed (desktop) = icons only, with the
     group headings turned into thin dividers. --}}
<aside class="shrink-0">
    <div
        x-show="$store.sidebar.mobileOpen"
        x-cloak
        @click="$store.sidebar.mobileOpen = false"
        class="lg:hidden fixed inset-0 z-40 bg-brand-ink/50"
        style="display: none;"
    ></div>

    <nav
        aria-label="{{ __('Main') }}"
        @click.outside="$store.sidebar.mobileOpen = false"
        {{-- Off-screen on mobile and expanded on desktop in the static
             classes, so the server HTML is already right before Alpine
             starts. Collapsed width comes from the html.sidebar-collapsed
             class (see tailwind.config.js), never from an Alpine binding. --}}
        :class="{ '!translate-x-0': $store.sidebar.mobileOpen }"
        class="fixed lg:relative inset-y-0 left-0 z-50 flex h-full w-[280px] lg:w-64 lg:sidebar-collapsed:w-[72px] -translate-x-full lg:translate-x-0 flex-col border-r border-gray-200 bg-white shadow-2xl lg:shadow-none dark:border-transparent dark:bg-brand-ink transition-[width,transform] duration-200 ease-in-out"
    >
        {{-- Brand --}}
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-gray-200 px-5 dark:border-stone-800 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="" class="h-9 w-9 shrink-0 object-cover">
            @else
                {{-- No logo: the gym's initial (ink tile in light mode, amber in dark). --}}
                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center bg-brand-ink text-base font-extrabold text-indigo-400 dark:bg-indigo-400 dark:text-brand-ink">{{ $initial }}</span>
            @endif

            <span class="min-w-0 flex-1 lg:sidebar-collapsed:hidden">
                <span class="block truncate font-extrabold tracking-tight text-gray-900 dark:text-stone-50">{{ $settings->application_name }}</span>
                @if ($settings->location)
                    <span class="block truncate text-xs text-gray-500 dark:text-stone-400">{{ $settings->location }}</span>
                @endif
            </span>

            <button type="button" @click="$store.sidebar.mobileOpen = false" aria-label="{{ __('Close menu') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center border border-gray-200 text-gray-600 hover:bg-gray-100 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800 lg:hidden">
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        {{-- Links --}}
        <div @click="$store.sidebar.mobileOpen = false" class="flex-1 overflow-y-auto px-3 py-3 lg:sidebar-collapsed:px-2">
            @foreach ($groups as $group => $links)
                @if (! $loop->first)
                    {{-- A thin divider stands in for the heading when collapsed --}}
                    <div role="separator" class="mx-2 my-2.5 hidden h-px bg-gray-200 dark:bg-stone-800 lg:sidebar-collapsed:block"></div>
                @endif
                <p @class([
                    'px-3 pb-1.5 text-[11px] font-bold uppercase tracking-[.08em] text-gray-500 dark:text-stone-400 lg:sidebar-collapsed:hidden',
                    'pt-1' => $loop->first,
                    'pt-4' => ! $loop->first,
                ])>{{ $group }}</p>

                <div class="space-y-0.5">
                    @foreach ($links as $link)
                        @php $active = request()->routeIs($link['match']); @endphp
                        <x-sidebar-link :href="route($link['route'])" :active="$active" title="{{ $link['label'] }}" wire:navigate>
                            <x-icon :name="$link['icon']" class="h-5 w-5 shrink-0" />
                            <span class="truncate lg:sidebar-collapsed:sr-only">{{ $link['label'] }}</span>
                            @if (! empty($link['badge']))
                                {{-- Expanded: "5 expired"; collapsed: a red count dot on the icon --}}
                                <span title="{{ __('Expired memberships') }}" class="ml-auto shrink-0 px-1.5 py-px text-[11px] font-extrabold {{ $active ? 'bg-red-900 text-red-100' : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-100' }} lg:sidebar-collapsed:hidden">{{ __(':count expired', ['count' => $link['badge']]) }}</span>
                                <span aria-hidden="true" class="absolute right-2.5 top-1.5 hidden h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-extrabold text-white lg:sidebar-collapsed:flex">{{ $link['badge'] > 99 ? '99+' : $link['badge'] }}</span>
                            @endif
                        </x-sidebar-link>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- Who's signed in --}}
        <div class="flex shrink-0 items-center gap-2.5 border-t border-gray-200 p-3 dark:border-stone-800 lg:sidebar-collapsed:flex-col lg:sidebar-collapsed:px-0">
            <a href="{{ route('profile') }}" wire:navigate title="{{ __('Your profile') }}" class="flex min-w-0 flex-1 items-center gap-2.5 lg:sidebar-collapsed:flex-none">
                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-extrabold text-gray-800 dark:bg-stone-800 dark:text-stone-100">{{ $userInitials }}</span>
                <span class="min-w-0 lg:sidebar-collapsed:sr-only">
                    <span class="block truncate text-sm font-bold text-gray-900 dark:text-stone-50">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-gray-500 dark:text-stone-400">{{ $isAdmin ? __('Administrator') : __('Manager') }} · {{ __('Profile') }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="{{ __('Log out') }}" title="{{ __('Log out') }}"
                        class="flex h-10 w-10 items-center justify-center border border-gray-200 text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:border-stone-700 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100">
                    <x-icon name="logout" class="h-[18px] w-[18px]" />
                </button>
            </form>
        </div>
    </nav>
</aside>
