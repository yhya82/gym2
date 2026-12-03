@use('App\Support\DashboardUi')
@php
    $currency = \App\Models\ApplicationSetting::current()->currency;
    $revenue = $this->revenueCard;
    $outstanding = $this->outstanding;

    $periodLabels = ['daily' => __('Daily'), 'monthly' => __('Monthly'), 'yearly' => __('Yearly'), 'total' => __('Total')];
    // Which window Payments / Average cover, under their labels.
    $periodNotes = ['daily' => __('Today'), 'monthly' => __('This month'), 'yearly' => __('This year'), 'total' => __('All time')];
    // The chart's highlighted (last) bar, for its legend.
    $currentKey = ['daily' => __('Today'), 'monthly' => __('This month'), 'yearly' => __('This year'), 'total' => __('Up to now')][$revenuePeriod];

    // Revenue going up is good news: green up, red down, grey flat or with
    // nothing earlier to compare against.
    $pillTone = match ($revenue['tone']) {
        'good' => 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300',
        'bad' => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300',
        default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
    };
    $pillText = $revenue['pct'] === null
        ? __('New')
        : ($revenue['pct'] > 0 ? '+' : ($revenue['pct'] < 0 ? '−' : '')).number_format(abs($revenue['pct']), 1).'%';
@endphp

<div class="flex flex-col gap-3.5">
    @include('livewire.partials.dashboard-header')

    @include('livewire.partials.dashboard-members', ['stats' => $stats, 'outstanding' => $outstanding, 'currency' => $currency])

    {{-- Money: Revenue (2×2) with Payments, Average and Expenses beside it
         on large screens; two columns on tablets; one on phones. --}}
    <h2 class="{{ DashboardUi::SECTION }}">{{ __('Money') }}</h2>
    <section class="grid gap-3.5 md:grid-cols-2 lg:grid-cols-4">
        <article aria-labelledby="revenue-heading" class="{{ DashboardUi::CARD }} md:col-span-2 lg:row-span-2">
            <div class="flex flex-wrap items-center gap-3">
                <span aria-hidden="true" class="{{ DashboardUi::tile('amber') }}"><x-icon name="revenue" class="h-[19px] w-[19px]" /></span>
                <div class="min-w-0 flex-1">
                    <span id="revenue-heading" class="{{ DashboardUi::LABEL }}">{{ __('Revenue') }}</span>
                    <span class="{{ DashboardUi::SUB }}">{{ __('Payments received') }}</span>
                </div>
                <div role="group" aria-label="{{ __('Revenue period') }}" class="grid w-full grid-cols-4 border border-gray-200 dark:border-gray-700 sm:inline-flex sm:w-auto">
                    @foreach ($periodLabels as $key => $label)
                        <button
                            type="button"
                            wire:click="setRevenuePeriod('{{ $key }}')"
                            aria-pressed="{{ $revenuePeriod === $key ? 'true' : 'false' }}"
                            @class([
                                'min-h-[40px] px-4 text-sm font-semibold transition-colors',
                                'bg-indigo-400 text-brand-ink' => $revenuePeriod === $key,
                                'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-100' => $revenuePeriod !== $key,
                            ])
                        >{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div wire:loading.class="opacity-60" wire:target="setRevenuePeriod,revenueRange" class="flex flex-1 flex-col">
                <p class="mt-3.5 break-all text-4xl font-extrabold leading-tight tracking-tight tabular-nums text-gray-900 dark:text-gray-100 sm:text-[40px]">
                    <span class="{{ DashboardUi::CUR }}">{{ $currency }}</span>{{ number_format($revenue['value'], 2) }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold tabular-nums {{ $pillTone }}">
                        @if ($revenue['direction'] === 'up')
                            <svg aria-hidden="true" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg>
                        @elseif ($revenue['direction'] === 'down')
                            <svg aria-hidden="true" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7l10 10"/><path d="M17 8v9H8"/></svg>
                        @endif
                        {{ $pillText }}
                    </span>
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $revenue['note'] }}</span>
                </div>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-2 border border-gray-200 dark:border-gray-700 px-2.5 py-1 text-xs font-semibold text-gray-500 dark:text-gray-400">
                        <x-icon name="calendar" class="h-3.5 w-3.5" aria-hidden="true" />
                        {{ $revenue['label'] }}
                    </span>

                    <label class="sr-only" for="revenue-range">{{ __('Chart range') }}</label>
                    {{-- Keyed by period so a filter change renders a fresh select
                         with the right option marked (see AdminDashboard::CHART_RANGES). --}}
                    <select id="revenue-range" wire:key="revenue-range-{{ $revenuePeriod }}" wire:model.live="revenueRange" class="border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 py-1.5 text-xs font-semibold text-gray-700 focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach (\App\Livewire\AdminDashboard::CHART_RANGES[$revenuePeriod] as $value => $label)
                            <option value="{{ $value }}" @selected($revenueRange === (string) $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Bars follow the filter (per day / month / year, or the
                     running total); the last bar — now — is highlighted. --}}
                <div wire:ignore class="relative mt-5 h-60 w-full min-w-0 flex-1 lg:min-h-[250px]"
                    x-data="revenueChart(@js($revenueSeries['labels']), @js($revenueSeries['values']), @js($currency))"
                    x-init="init()"
                >
                    <canvas x-ref="canvas" role="img" aria-label="{{ $this->chartTitle() }}"></canvas>
                </div>

                <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1.5"><i aria-hidden="true" class="inline-block h-3 w-3 bg-brand-hot"></i>{{ $currentKey }}</span>
                    <span class="flex items-center gap-1.5"><i aria-hidden="true" class="inline-block h-3 w-3 bg-indigo-200 dark:bg-indigo-800"></i>{{ __('Earlier') }}</span>
                </div>
            </div>

            @script
            <script>
                // The Chart instance lives in this closure, NOT on the Alpine
                // component: Alpine makes its data reactive, and a reactive
                // Chart.js object recurses through its own proxies ("Maximum
                // call stack size exceeded"). Plain copies of the data go to
                // Chart.js for the same reason.
                Alpine.data('revenueChart', (labels, data, currency) => {
                    let chart = null;
                    let observer = null;
                    const plain = (value) => JSON.parse(JSON.stringify(value));
                    const isDark = () => document.documentElement.classList.contains('dark');

                    // Earlier bars soft amber, the last (current) bar orange —
                    // with dark-theme equivalents.
                    const palette = () => isDark()
                        ? { earlier: '#5c4317', hover: '#7a5a1f', current: '#ea580c', grid: '#2e2a23', tick: '#b3aca0' }
                        : { earlier: '#fdd89b', hover: '#fcd34d', current: '#ea580c', grid: '#f1e4cc', tick: '#57534e' };

                    const colours = (values, key) => values.map((_, i) => i === values.length - 1 ? palette().current : palette()[key]);

                    const restyle = () => {
                        const p = palette();
                        const set = chart.data.datasets[0];
                        set.backgroundColor = colours(set.data, 'earlier');
                        set.hoverBackgroundColor = colours(set.data, 'hover');
                        chart.options.scales.x.ticks.color = p.tick;
                        chart.options.scales.y.ticks.color = p.tick;
                        chart.options.scales.y.grid.color = p.grid;
                        chart.update();
                    };

                    return {
                        init() {
                            const existingChart = Chart.getChart(this.$refs.canvas);
                            if (existingChart) {
                                existingChart.destroy();
                            }

                            const values = plain(data);

                            chart = new Chart(this.$refs.canvas, {
                                type: 'bar',
                                data: {
                                    labels: plain(labels),
                                    datasets: [{
                                        label: 'Revenue',
                                        data: values,
                                        backgroundColor: colours(values, 'earlier'),
                                        hoverBackgroundColor: colours(values, 'hover'),
                                        borderRadius: 0,
                                        maxBarThickness: 56,
                                    }],
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            callbacks: {
                                                label: (ctx) => currency + ' ' + Number(ctx.parsed.y).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
                                            },
                                        },
                                    },
                                    scales: {
                                        x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0, color: palette().tick } },
                                        // Scaled to the data, never a fixed maximum.
                                        y: { beginAtZero: true, grid: { color: palette().grid }, border: { display: false }, ticks: { color: palette().tick } },
                                    },
                                },
                            });

                            // Fires whenever the filter, the range menu or a
                            // live payment update changes the series.
                            $wire.$watch('revenueSeries', (value) => {
                                const series = plain(value);
                                chart.data.labels = series.labels;
                                chart.data.datasets[0].data = series.values;
                                restyle();
                            });

                            // Follow the theme toggle.
                            observer = new MutationObserver(() => chart && restyle());
                            observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
                        },

                        destroy() {
                            observer?.disconnect();
                            if (chart) {
                                chart.destroy();
                                chart = null;
                            }
                        },
                    };
                });
            </script>
            @endscript
        </article>

        <article class="{{ DashboardUi::CARD }}">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="{{ DashboardUi::tile('amber') }}"><x-icon name="check-circle" class="h-[19px] w-[19px]" /></span>
                <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Payments') }}</span><span class="{{ DashboardUi::SUB }}">{{ $periodNotes[$revenuePeriod] }}</span></div>
            </div>
            <p class="{{ DashboardUi::MID }}">{{ number_format($revenue['payments']) }}</p>
            <p class="mt-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('Payments recorded') }}</p>
        </article>

        <article class="{{ DashboardUi::CARD }}">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="{{ DashboardUi::tile('amber') }}"><x-icon name="bars" class="h-[19px] w-[19px]" /></span>
                <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Average payment') }}</span><span class="{{ DashboardUi::SUB }}">{{ $periodNotes[$revenuePeriod] }}</span></div>
            </div>
            <p class="{{ DashboardUi::MID }} break-all"><span class="{{ DashboardUi::CUR }}">{{ $currency }}</span>{{ number_format($revenue['average'], 2) }}</p>
            <p class="mt-2 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('Per payment') }}</p>
        </article>

        <article class="{{ DashboardUi::CARD }} md:col-span-2">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="{{ DashboardUi::tile('org') }}"><x-icon name="expenses" class="h-[19px] w-[19px]" /></span>
                <div class="min-w-0 flex-1"><span class="{{ DashboardUi::LABEL }}">{{ __('Expenses') }}</span><span class="{{ DashboardUi::SUB }}">{{ __('Money spent · all time') }}</span></div>
            </div>
            <div class="flex flex-wrap items-end justify-between gap-3.5">
                <p class="mt-3.5 break-all text-4xl font-extrabold leading-tight tracking-tight tabular-nums text-gray-900 dark:text-gray-100 sm:text-[40px]">
                    <span class="{{ DashboardUi::CUR }}">{{ $currency }}</span>{{ number_format((float) ($stats['total_expenses'] ?? 0), 2) }}
                </p>
                <a href="{{ route('expenses.index', ['create' => 1]) }}" wire:navigate class="{{ DashboardUi::btn('bad') }}">
                    <x-icon name="plus" class="h-4 w-4" aria-hidden="true" />
                    {{ __('Log expense') }}
                </a>
            </div>
            <p class="mt-auto flex items-center gap-2 border-t border-dashed border-gray-200 pt-3.5 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                <span aria-hidden="true" class="{{ DashboardUi::LIVE_DOT }}"></span>
                {{ __('Live · updates as expenses are logged') }}
            </p>
        </article>
    </section>

    @include('livewire.partials.dashboard-actions', ['isAdmin' => true])

    <livewire:member-form />
    <livewire:record-payment-modal />
    {{-- "Renew instead" from the payment box, for an expired member --}}
    <livewire:renewal-modal />
</div>
