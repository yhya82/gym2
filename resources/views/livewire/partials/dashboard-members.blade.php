{{-- The Members row. $stats: total/active/expired counts. $outstanding
     (Admin only): ['amount', 'members'] — money owed, shown as a fourth card. --}}
@use('App\Support\DashboardUi')
@php
    $total = (int) ($stats['total_members'] ?? 0);
    $active = (int) ($stats['active_members'] ?? 0);
    $expired = (int) ($stats['expired_members'] ?? 0);
    // No members yet: no percentages to show (and nothing to divide by).
    $share = fn (int $n) => $total > 0 ? round($n / $total * 100) : null;
    $outstanding ??= null;
@endphp

<h2 class="{{ DashboardUi::SECTION }}">{{ __('Members') }}</h2>
<section aria-label="{{ __('Members at a glance') }}" @class(['grid gap-3.5 sm:grid-cols-2', 'lg:grid-cols-4' => $outstanding, 'lg:grid-cols-3' => ! $outstanding])>
    <article class="{{ DashboardUi::CARD }}">
        <div class="flex items-center gap-3">
            <span aria-hidden="true" class="{{ DashboardUi::tile('amber') }}"><x-icon name="group" class="h-[19px] w-[19px]" /></span>
            <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Total members') }}</span><span class="{{ DashboardUi::SUB }}">{{ __('All on record') }}</span></div>
        </div>
        <p class="{{ DashboardUi::MID }}">{{ number_format($total) }}</p>
        @if ($total > 0)
            <div class="mt-3.5 flex h-2 gap-0.5 bg-gray-100 dark:bg-gray-700" role="img" aria-label="{{ __(':active active, :expired expired', ['active' => $active, 'expired' => $expired]) }}">
                <span class="block h-full bg-indigo-400" style="width: {{ $active / $total * 100 }}%"></span>
                <span class="block h-full bg-red-600 dark:bg-red-400" style="width: {{ $expired / $total * 100 }}%"></span>
            </div>
            <p class="mt-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __(':active active · :expired expired', ['active' => $active, 'expired' => $expired]) }}</p>
        @else
            <p class="mt-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('No members yet') }}</p>
        @endif
    </article>

    <article class="{{ DashboardUi::CARD }}">
        <div class="flex items-center gap-3">
            <span aria-hidden="true" class="{{ DashboardUi::tile('good') }}"><x-icon name="check-circle" class="h-[19px] w-[19px]" /></span>
            <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Active members') }}</span><span class="{{ DashboardUi::SUB }}">{{ __('Membership in date') }}</span></div>
        </div>
        <p class="{{ DashboardUi::MID }}">{{ number_format($active) }}</p>
        @if ($share($active) !== null)
            <p class="mt-2 text-xs font-semibold text-green-700 dark:text-green-400">{{ __(':pct% of all members', ['pct' => $share($active)]) }}</p>
        @endif
    </article>

    <article class="{{ DashboardUi::CARD }}">
        <div class="flex items-center gap-3">
            <span aria-hidden="true" class="{{ DashboardUi::tile('bad') }}"><x-icon name="x-circle" class="h-[19px] w-[19px]" /></span>
            <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Expired members') }}</span><span class="{{ DashboardUi::SUB }}">{{ __('Need renewal') }}</span></div>
        </div>
        <p class="{{ DashboardUi::MID }}">{{ number_format($expired) }}</p>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2.5">
            @if ($share($expired) !== null)
                <span class="text-xs font-semibold text-red-700 dark:text-red-400">{{ __(':pct% of all members', ['pct' => $share($expired)]) }}</span>
            @endif
            @if ($expired > 0)
                <a href="{{ route('members.index', ['status' => 'expired']) }}" wire:navigate class="{{ DashboardUi::btn('good') }}">{{ __('Renew') }}</a>
            @endif
        </div>
    </article>

    @if ($outstanding)
        <article class="{{ DashboardUi::CARD_WARN }}">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="{{ DashboardUi::tile('org') }}"><x-icon name="clock" class="h-[19px] w-[19px]" /></span>
                <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Outstanding') }}</span><span class="{{ DashboardUi::SUB }}">{{ __('Unpaid balances') }}</span></div>
            </div>
            <p class="{{ DashboardUi::MID }} break-all"><span class="{{ DashboardUi::CUR }}">{{ $currency }}</span>{{ number_format($outstanding['amount'], 2) }}</p>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-2.5">
                @if ($outstanding['members'] > 0)
                    <span class="bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800 dark:bg-red-500/15 dark:text-red-300">{{ trans_choice(':count member owes|:count members owe', $outstanding['members']) }}</span>
                    {{-- Opens the payment box listing only members who owe --}}
                    <button type="button" x-on:click="$dispatch('record-payment', { owingOnly: true })" class="{{ DashboardUi::btn('bad') }}">{{ __('Collect') }}</button>
                @else
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('Nobody owes anything') }}</span>
                @endif
            </div>
        </article>
    @endif
</section>
