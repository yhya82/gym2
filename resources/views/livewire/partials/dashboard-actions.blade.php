{{-- Quick actions. Record payment and Renew need a member chosen first —
     payments are taken on a member's page — so they open the Members list
     (Renew already filtered to expired). Add plan is Admin-only ($isAdmin). --}}
@use('App\Support\DashboardUi')
@php
    $actions = [
        // Coloured by what each does — see DashboardUi::ACTION_CARDS.
        ['label' => __('Record payment'), 'hint' => __('Take a member payment'), 'icon' => 'payments', 'tone' => 'good',
         'href' => route('members.index')],
        ['label' => __('Add member'), 'hint' => __('Register someone new'), 'icon' => 'user-plus', 'tone' => 'blue',
         'click' => "\$dispatch('create-member')"],
        ['label' => __('Renew member'), 'hint' => __('Extend a membership'), 'icon' => 'refresh', 'tone' => 'good',
         'href' => route('members.index', ['status' => 'expired'])],
    ];

    if ($isAdmin) {
        $actions[] = ['label' => __('Add plan'), 'hint' => __('Create a membership plan'), 'icon' => 'plus-list', 'tone' => 'violet',
            'href' => route('plans.index', ['create' => 1])];
    }

    $base = 'group flex min-h-[88px] w-full items-center gap-4 border border-t-[3px] px-5 py-4 text-left shadow-sm transition hover:-translate-y-px hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
@endphp

<h2 class="{{ DashboardUi::SECTION }}">{{ __('Quick actions') }}</h2>
<section aria-label="{{ __('Quick actions') }}" @class(['grid gap-3.5 sm:grid-cols-2', 'lg:grid-cols-4' => $isAdmin, 'lg:grid-cols-3' => ! $isAdmin])>
    @foreach ($actions as $action)
        @php
            $classes = $base.' '.DashboardUi::ACTION_CARDS[$action['tone']];
        @endphp
        @if (isset($action['click']))
            <button type="button" wire:click="{{ $action['click'] }}" class="{{ $classes }}">
        @else
            <a href="{{ $action['href'] }}" wire:navigate class="{{ $classes }}">
        @endif
            <span aria-hidden="true" class="flex h-[50px] w-[50px] shrink-0 items-center justify-center {{ DashboardUi::TONES[$action['tone']] }}"><x-icon :name="$action['icon']" class="h-[21px] w-[21px]" /></span>
            <span class="min-w-0">
                <b class="block text-[15px] font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $action['label'] }}</b>
                <em class="mt-0.5 block text-xs not-italic text-gray-600 dark:text-gray-300">{{ $action['hint'] }}</em>
            </span>
            <x-icon name="chevron-right" aria-hidden="true" class="ml-auto h-[34px] w-[34px] shrink-0 rounded-full border bg-white/60 p-[9px] transition group-hover:translate-x-0.5 dark:bg-transparent {{ DashboardUi::ACTION_ARROWS[$action['tone']] }}" />
        @if (isset($action['click']))
            </button>
        @else
            </a>
        @endif
    @endforeach
</section>
