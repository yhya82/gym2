{{-- Quick actions. Record payment and Renew need a member chosen first —
     payments are taken on a member's page — so they open the Members list
     (Renew already filtered to expired). Add plan is Admin-only ($isAdmin). --}}
@use('App\Support\DashboardUi')
@php
    $actions = [
        ['label' => __('Record payment'), 'hint' => __('Take a member payment'), 'icon' => 'payments', 'tone' => 'amber', 'primary' => true,
         'href' => route('members.index')],
        ['label' => __('Add member'), 'hint' => __('Register someone new'), 'icon' => 'user-plus', 'tone' => 'amber', 'primary' => false,
         'click' => "\$dispatch('create-member')"],
        ['label' => __('Renew member'), 'hint' => __('Extend a membership'), 'icon' => 'refresh', 'tone' => 'good', 'primary' => false,
         'href' => route('members.index', ['status' => 'expired'])],
    ];

    if ($isAdmin) {
        $actions[] = ['label' => __('Add plan'), 'hint' => __('Create a membership plan'), 'icon' => 'plus-list', 'tone' => 'org', 'primary' => false,
            'href' => route('plans.index', ['create' => 1])];
    }

    $base = 'group flex min-h-[88px] w-full items-center gap-4 border border-t-2 px-5 py-4 text-left shadow-sm transition hover:-translate-y-px hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
@endphp

<h2 class="{{ DashboardUi::SECTION }}">{{ __('Quick actions') }}</h2>
<section aria-label="{{ __('Quick actions') }}" @class(['grid gap-3.5 sm:grid-cols-2', 'lg:grid-cols-4' => $isAdmin, 'lg:grid-cols-3' => ! $isAdmin])>
    @foreach ($actions as $action)
        @php
            $classes = $base.' '.($action['primary']
                ? 'border-indigo-200 border-t-indigo-400 bg-indigo-50 hover:bg-indigo-100 dark:border-indigo-500/30 dark:border-t-indigo-500 dark:bg-indigo-500/10 dark:hover:bg-indigo-500/15'
                : 'border-gray-200 border-t-gray-300 bg-white hover:border-t-indigo-500 hover:bg-gray-50 dark:border-gray-700 dark:border-t-gray-600 dark:bg-gray-800 dark:hover:bg-gray-700/50');
        @endphp
        @if (isset($action['click']))
            <button type="button" wire:click="{{ $action['click'] }}" class="{{ $classes }}">
        @else
            <a href="{{ $action['href'] }}" wire:navigate class="{{ $classes }}">
        @endif
            <span aria-hidden="true" class="flex h-[50px] w-[50px] shrink-0 items-center justify-center {{ DashboardUi::TONES[$action['tone']] }}"><x-icon :name="$action['icon']" class="h-[21px] w-[21px]" /></span>
            <span class="min-w-0">
                <b class="block text-[15px] font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $action['label'] }}</b>
                <em class="mt-0.5 block text-xs not-italic text-gray-500 dark:text-gray-400">{{ $action['hint'] }}</em>
            </span>
            <x-icon name="chevron-right" aria-hidden="true" class="ml-auto h-[34px] w-[34px] shrink-0 rounded-full border border-gray-200 p-[9px] text-gray-500 transition group-hover:translate-x-0.5 group-hover:border-indigo-500 group-hover:text-indigo-600 dark:border-gray-700 dark:text-gray-400 dark:group-hover:text-indigo-300" />
        @if (isset($action['click']))
            </button>
        @else
            </a>
        @endif
    @endforeach
</section>
