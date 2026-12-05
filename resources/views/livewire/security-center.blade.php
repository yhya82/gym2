@php
    $score = $this->score;
    $stats = $this->stats;
    $policy = $this->policy;

    $gradeClasses = match ($score['grade']) {
        'Strong' => 'bg-green-100 text-green-800 dark:bg-green-500/10 dark:text-green-400',
        'Fair' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/10 dark:text-amber-400',
        default => 'bg-red-100 text-red-800 dark:bg-red-500/10 dark:text-red-400',
    };
    $ringColor = match ($score['grade']) {
        'Strong' => '#16A34A',
        'Fair' => '#D97706',
        default => '#DC2626',
    };
    // Ring circumference for r=28.
    $circumference = 175.93;
    $dash = round($circumference * $score['score'] / 100, 2);

    $tabs = [
        'overview' => __('Overview'),
        'failed' => __('Failed Logins'),
        'policy' => __('Password Policy'),
        'locked' => __('Locked Accounts'),
        'sessions' => __('Active Sessions'),
        'events' => __('Security Events'),
    ];

    // Amber cards: thin border, 3px top edge (amber unless a card says otherwise).
    $cardBase = 'border border-gray-200 border-t-[3px] dark:border-gray-700 bg-white dark:bg-gray-800';
    $cardClass = $cardBase.' border-t-indigo-500 dark:border-t-indigo-500';
    $scoreEdge = match ($score['grade']) {
        'Strong' => 'border-t-green-700',
        'Fair' => 'border-t-indigo-500',
        default => 'border-t-red-700',
    };
    $inputClass = 'block w-28 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $rowClass = 'flex flex-wrap items-center gap-x-8 gap-y-3 px-6 py-4 border-b border-gray-100 dark:border-gray-700';
@endphp

<div class="space-y-6">
    {{-- Heading + security score --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        {{-- Same look as <x-page-intro>; inline because the score card shares this row. --}}
        <div class="min-w-0">
            <h2 class="border-l-[5px] border-brand-hot pl-3.5 text-[26px] font-extrabold leading-tight tracking-tight text-gray-900 dark:text-gray-100">{{ __('Security center') }}</h2>
            <p class="ml-[19px] mt-1 hidden text-sm text-gray-500 dark:text-gray-400 md:block">{{ __('Password policy, account lockouts and signed-in sessions.') }}</p>
        </div>

        <div class="flex items-center gap-4 {{ $cardBase }} {{ $scoreEdge }} py-3 pl-3 pr-5">
            <svg role="img" aria-label="{{ __('Security score :score out of 100', ['score' => $score['score']]) }}" width="64" height="64" viewBox="0 0 64 64">
                <circle cx="32" cy="32" r="28" fill="none" stroke-width="6" class="stroke-gray-100 dark:stroke-gray-700"></circle>
                <circle cx="32" cy="32" r="28" fill="none" stroke="{{ $ringColor }}" stroke-width="6" stroke-linecap="round"
                        stroke-dasharray="{{ $dash }} {{ $circumference }}" transform="rotate(-90 32 32)"></circle>
                <text x="32" y="37" text-anchor="middle" font-size="17" font-weight="700" class="fill-gray-900 dark:fill-gray-100">{{ $score['score'] }}</text>
            </svg>
            <div class="flex flex-col gap-0.5">
                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Security score') }}</span>
                <span class="text-base font-bold text-gray-900 dark:text-gray-100">
                    {{ $score['score'] }} / 100
                    <span class="ml-1 rounded-full px-2 py-0.5 text-xs font-semibold {{ $gradeClasses }}">{{ __($score['grade']) }}</span>
                </span>
                @if (count($score['recommendations']))
                    <button type="button" wire:click="selectTab('overview')" class="text-left text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                        {{ trans_choice(':count improvement available|:count improvements available', count($score['recommendations'])) }} →
                    </button>
                @else
                    <span class="text-sm text-green-700 dark:text-green-400">{{ __('Policy meets every recommendation') }}</span>
                @endif
            </div>
        </div>
    </div>

    @include('settings.partials.tabs', ['current' => 'settings.security'])

    {{-- Stat cards --}}
    <section aria-label="{{ __('Login and session statistics') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            ['label' => __('Total logins'), 'value' => $stats['total_logins'], 'hint' => __('All attempts, all time'), 'color' => 'text-gray-900 dark:text-gray-100', 'edge' => 'border-t-indigo-500'],
            ['label' => __('Successful logins'), 'value' => $stats['successful_logins'], 'hint' => $stats['total_logins'] ? __(':pct% of attempts', ['pct' => round($stats['successful_logins'] / $stats['total_logins'] * 100, 1)]) : __('No attempts yet'), 'color' => 'text-green-700 dark:text-green-400', 'edge' => 'border-t-green-700'],
            ['label' => __('Failed logins'), 'value' => $stats['failed_logins'], 'hint' => __('Includes unknown emails'), 'color' => 'text-red-700 dark:text-red-400', 'edge' => 'border-t-red-700'],
            ['label' => __('Accounts locked right now'), 'value' => $stats['locked_accounts'], 'hint' => __('See Locked Accounts'), 'color' => 'text-orange-800 dark:text-orange-400', 'edge' => 'border-t-brand-hot'],
            ['label' => __('Active sessions'), 'value' => $stats['active_sessions'], 'hint' => __('Not yet timed out'), 'color' => 'text-gray-900 dark:text-gray-100', 'edge' => 'border-t-indigo-500'],
            ['label' => __('Currently online'), 'value' => $stats['online_users'], 'hint' => __('Active in the last 5 minutes'), 'color' => 'text-gray-900 dark:text-gray-100', 'edge' => 'border-t-indigo-500'],
        ] as $card)
            <div class="{{ $cardBase }} {{ $card['edge'] }} px-5 py-4">
                <p class="text-xs font-semibold uppercase tracking-[.07em] text-gray-600 dark:text-gray-400">{{ $card['label'] }}</p>
                <p class="mt-1.5 text-3xl font-extrabold tracking-tight tabular-nums {{ $card['color'] }}">{{ number_format($card['value']) }}</p>
                <p class="mt-0.5 text-xs font-semibold text-gray-600 dark:text-gray-400">{{ $card['hint'] }}</p>
            </div>
        @endforeach
    </section>

    {{-- Security Center tabs --}}
    <div role="tablist" aria-label="{{ __('Security Center sections') }}" class="inline-flex max-w-full flex-wrap border border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                role="tab"
                aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                wire:click="selectTab('{{ $key }}')"
                @class([
                    'inline-flex items-center gap-2 min-h-[44px] px-4 text-sm font-semibold',
                    'bg-indigo-400 text-brand-ink' => $tab === $key,
                    'text-gray-600 dark:text-gray-300 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-gray-100' => $tab !== $key,
                ])
            >
                {{ $label }}
                @if ($key === 'locked' && $stats['locked_accounts'])
                    <span class="rounded-full bg-amber-100 dark:bg-amber-500/10 px-2 text-xs font-bold text-amber-800 dark:text-amber-400">{{ $stats['locked_accounts'] }}</span>
                @endif
                @if ($key === 'failed' && $this->threats->isNotEmpty())
                    <span title="{{ __('Threats in the last 24 hours') }}" class="rounded-full bg-red-100 dark:bg-red-500/15 px-2 text-xs font-bold text-red-800 dark:text-red-300">{{ $this->threats->count() }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- ============================== Overview ============================== --}}
    @if ($tab === 'overview')
        <div role="tabpanel" class="grid gap-4 lg:grid-cols-3">
            <section class="{{ $cardClass }} lg:col-span-2">
                <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Improve your password policy') }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if (count($score['recommendations']))
                                {{ __('Apply these to reach a score of 100.') }}
                            @else
                                {{ __('Nothing left to improve.') }}
                            @endif
                        </p>
                    </div>
                    @if (count($score['recommendations']))
                        <span class="whitespace-nowrap rounded-full bg-green-100 dark:bg-green-500/10 px-3 py-1 text-sm font-semibold text-green-800 dark:text-green-400">
                            +{{ 100 - $score['score'] }} {{ __('points available') }}
                        </span>
                    @endif
                </div>

                <ul class="px-6">
                    @foreach ($score['recommendations'] as $rec)
                        <li class="flex items-center gap-4 py-3.5 border-b border-gray-100 dark:border-gray-700 last:border-0">
                            <span class="w-10 text-sm font-bold text-green-700 dark:text-green-400">+{{ $rec['points'] }}</span>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ __($rec['title']) }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __($rec['detail']) }}</p>
                            </div>
                            <button type="button" wire:click="fixPolicy" class="min-h-[36px] px-3.5 rounded-md border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50 dark:bg-indigo-500/10 text-sm font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100">
                                {{ __('Fix') }}
                            </button>
                        </li>
                    @endforeach
                </ul>

                @if (count($score['passing']))
                    <div class="flex flex-wrap gap-x-6 gap-y-1 px-6 py-3.5 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/40 rounded-b-lg text-sm text-gray-600 dark:text-gray-300">
                        @foreach ($score['passing'] as $item)
                            <span><span class="font-semibold text-green-700 dark:text-green-400">✓</span> {{ __($item) }}</span>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="{{ $cardClass }}">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Needs attention') }}</h2>
                    <button type="button" wire:click="selectTab('locked')" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ __('View all') }}</button>
                </div>
                <ul class="px-6 py-2">
                    {{-- Threats from the last 24 hours first, then locked accounts --}}
                    @foreach ($this->threats->take(5) as $i => $threat)
                        <li wire:key="threat-{{ $i }}" class="flex items-start gap-3 py-3 border-b border-gray-100 dark:border-gray-700 last:border-0">
                            <span aria-hidden="true" class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300"><x-icon name="shield" class="h-4 w-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-red-800 dark:text-red-300">{{ $threat['title'] }}</p>
                                <p class="break-words text-sm text-gray-600 dark:text-gray-300">{{ $threat['detail'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Last :when', ['when' => $threat['last_at']->diffForHumans()]) }}</p>
                            </div>
                        </li>
                    @endforeach
                    @if ($this->threats->isNotEmpty())
                        <li class="py-2.5 border-b border-gray-100 dark:border-gray-700"><button type="button" wire:click="selectTab('failed')" class="text-sm font-semibold text-indigo-700 dark:text-indigo-300 hover:underline">{{ __('See failed logins') }} →</button></li>
                    @endif
                    @forelse ($this->lockedUsers->take(5) as $user)
                        <li wire:key="att-{{ $user->id }}" class="flex items-center justify-between gap-3 py-3 border-b border-gray-100 dark:border-gray-700 last:border-0">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Locked · unlocks :when', ['when' => $user->locked_until->diffForHumans()]) }}</p>
                            </div>
                            <button type="button" wire:click="unlock({{ $user->id }})" class="min-h-[36px] px-3 rounded-md border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50 dark:bg-indigo-500/10 text-sm font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Unlock') }}</button>
                        </li>
                    @empty
                        @if ($this->threats->isEmpty())
                            <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('No threats and no locked accounts.') }}</li>
                        @endif
                    @endforelse
                </ul>
            </section>

            <section class="{{ $cardClass }} lg:col-span-3 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Latest security events') }}</h2>
                    <button type="button" wire:click="selectTab('events')" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ __('View all events') }} →</button>
                </div>
                @include('livewire.partials.security-event-list', ['events' => $this->recentEvents, 'badgeFor' => fn ($action) => $this->eventBadge($action)])
            </section>
        </div>
    @endif

    {{-- ============================ Failed Logins ============================ --}}
    @if ($tab === 'failed')
        @php
            $periods = ['24h' => __('Last 24 hours'), '7d' => __('Last 7 days'), '30d' => __('Last 30 days')];
            $failed = $this->failedLogins;
        @endphp
        <section role="tabpanel" aria-labelledby="failed-heading" class="{{ $cardClass }} overflow-hidden" x-data="{ confirmExport: false }">
            <div class="flex flex-wrap items-start justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <div class="min-w-0">
                    <h2 id="failed-heading" class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Failed logins by email') }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Every wrong password and refused sign-in, including emails that have no account.') }}</p>
                </div>
                <button type="button" x-on:click="confirmExport = true" @disabled($failed->isEmpty())
                        class="inline-flex min-h-[40px] items-center gap-2 bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800 disabled:opacity-50">
                    <x-icon name="download" class="h-4 w-4" />
                    {{ __('Export CSV') }}
                </button>
            </div>

            <div class="flex flex-wrap gap-2 px-6 py-3 border-b border-gray-100 dark:border-gray-700" role="group" aria-label="{{ __('Period') }}">
                @foreach ($periods as $key => $label)
                    <button type="button" wire:click="setFailedPeriod('{{ $key }}')" aria-pressed="{{ $failedPeriod === $key ? 'true' : 'false' }}"
                            @class([
                                'min-h-[36px] border px-3.5 text-sm font-semibold',
                                'border-brand-ink bg-brand-ink text-indigo-400 dark:border-indigo-400 dark:bg-indigo-400 dark:text-brand-ink' => $failedPeriod === $key,
                                'border-gray-300 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' => $failedPeriod !== $key,
                            ])>{{ $label }}</button>
                @endforeach
            </div>

            @if ($failed->isEmpty())
                <p class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('No failed logins in this period.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/40 text-xs font-bold uppercase tracking-wide text-gray-900 dark:text-gray-100">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left">{{ __('Email') }}</th>
                                <th scope="col" class="px-4 py-2.5 text-left">{{ __('Account') }}</th>
                                <th scope="col" class="px-4 py-2.5 text-right">{{ __('Attempts') }}</th>
                                <th scope="col" class="px-4 py-2.5 text-left">{{ __('IP addresses') }}</th>
                                <th scope="col" class="px-4 py-2.5 text-left">{{ __('Last attempt') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($failed as $row)
                                @php
                                    $user = $row['user'];
                                    $hot = $row['attempts'] >= \App\Services\LoginThreatMonitor::GUESSING_FAILURES;
                                @endphp
                                <tr wire:key="failed-{{ md5($row['email']) }}" @class(['bg-red-50/60 dark:bg-red-500/5' => $hot])>
                                    <td class="px-4 py-3 align-top">
                                        <span class="break-all font-semibold text-gray-900 dark:text-gray-100">{{ $row['email'] }}</span>
                                        @if ($hot)
                                            <span class="ml-1.5 whitespace-nowrap bg-red-100 px-1.5 py-px text-[11px] font-bold text-red-800 dark:bg-red-500/15 dark:text-red-300">{{ __('Possible guessing') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        @if ($user)
                                            <a href="{{ route('users.show', $user) }}" wire:navigate class="font-medium text-gray-900 hover:underline dark:text-gray-100">{{ $user->name }}</a>
                                            @if ($user->trashed())
                                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('Deactivated') }}</span>
                                            @elseif ($user->locked_until?->isFuture())
                                                <span class="block text-xs font-semibold text-orange-800 dark:text-orange-400">{{ __('Locked until :time', ['time' => $user->locked_until->format('H:i')]) }}</span>
                                            @endif
                                        @else
                                            <span class="bg-gray-100 px-1.5 py-px text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-300">{{ __('No account') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-right tabular-nums">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ number_format($row['attempts']) }}</span>
                                        @if ($row['blocked'])
                                            <span class="block text-xs text-red-700 dark:text-red-400">{{ trans_choice(':count refused while blocked|:count refused while blocked', $row['blocked']) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top font-mono text-xs text-gray-700 dark:text-gray-300">
                                        @foreach (array_slice($row['ips'], 0, 3) as $ip)
                                            <span class="block">{{ $ip }}</span>
                                        @endforeach
                                        @if (count($row['ips']) > 3)
                                            <span class="block font-sans text-gray-500 dark:text-gray-400">{{ __('+:count more', ['count' => count($row['ips']) - 3]) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top whitespace-nowrap text-gray-600 dark:text-gray-300" title="{{ $row['last_at']->toDayDateTimeString() }}">{{ $row['last_at']->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <template x-teleport="body">
                <div x-show="confirmExport" x-cloak x-on:keydown.escape.window="confirmExport = false">
                    <x-confirm-dialog :title="__('Export failed logins?')" trap="confirmExport">
                        {{ __('Downloads a CSV of :count emails for the :period. It contains email and IP addresses, so store it carefully.', ['count' => $failed->count(), 'period' => mb_strtolower($periods[$failedPeriod])]) }}
                        <x-slot:footer>
                            <button type="button" x-on:click="confirmExport = false" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="exportFailedLogins" x-on:click="confirmExport = false" class="min-h-[44px] bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800">{{ __('Download CSV') }}</button>
                        </x-slot:footer>
                    </x-confirm-dialog>
                </div>
            </template>
        </section>
    @endif

    {{-- =========================== Password Policy =========================== --}}
    @if ($tab === 'policy')
        <section role="tabpanel" aria-labelledby="policy-heading" class="{{ $cardClass }} overflow-hidden"
                 x-data="{ saved: false }" x-on:security-policy-saved.window="saved = true; setTimeout(() => saved = false, 3000)">
            <div class="flex items-center justify-between gap-4 px-6 py-5 border-b border-gray-200 dark:border-gray-700">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 id="policy-heading" class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Password Policy') }}</h2>
                        @if ($editing)
                            <span class="rounded-full bg-indigo-100 dark:bg-indigo-500/10 px-2 py-0.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Editing') }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Applies whenever a password is created, reset or changed.') }}</p>
                </div>
                <button
                    type="button"
                    wire:click="{{ $editing ? 'cancelEditing' : 'startEditing' }}"
                    aria-label="{{ $editing ? __('Stop editing password policy') : __('Edit password policy') }}"
                    title="{{ $editing ? __('Stop editing') : __('Edit policy') }}"
                    aria-pressed="{{ $editing ? 'true' : 'false' }}"
                    @class([
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border',
                        'border-indigo-600 bg-indigo-600 text-white' => $editing,
                        'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700' => ! $editing,
                    ])
                >
                    <svg aria-hidden="true" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                </button>
            </div>

            <form wire:submit="savePolicy">
                {{-- Password strength --}}
                <h3 class="px-6 pt-3 pb-2 bg-gray-50 dark:bg-gray-700/40 border-b border-gray-100 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Password strength') }}</h3>

                <div class="{{ $rowClass }}">
                    <div class="flex-1 basis-72">
                        <label for="password_min_length" class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('Minimum password length') }}</label>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Between 6 and 64 characters.') }}</p>
                    </div>
                    <div class="basis-80">
                        @if ($editing)
                            <div class="flex items-center gap-2">
                                <input id="password_min_length" type="number" min="6" max="64" wire:model="password_min_length" class="{{ $inputClass }}">
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('characters') }}</span>
                            </div>
                            @error('password_min_length') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @else
                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ __(':n characters', ['n' => $policy['password_min_length']]) }}</span>
                        @endif
                    </div>
                </div>

                <div class="{{ $rowClass }} !items-start">
                    <div class="flex-1 basis-72">
                        <span class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('Password must contain') }}</span>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('At least one of each selected type.') }}</p>
                    </div>
                    <div class="basis-80">
                        @php
                            $charRules = [
                                'password_require_uppercase' => [__('Uppercase'), 'A–Z'],
                                'password_require_lowercase' => [__('Lowercase'), 'a–z'],
                                'password_require_number' => [__('Number'), '0–9'],
                                'password_require_symbol' => [__('Symbol'), '!@#$'],
                            ];
                        @endphp
                        @if ($editing)
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($charRules as $field => [$label, $hint])
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 rounded-md border border-gray-300 dark:border-gray-600 px-3 text-sm text-gray-900 dark:text-gray-100">
                                        <input type="checkbox" wire:model="{{ $field }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="flex-1">{{ $label }}</span>
                                        <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="flex flex-wrap gap-2">
                                @foreach ($charRules as $field => [$label, $hint])
                                    <span @class([
                                        'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-sm',
                                        'bg-green-100 dark:bg-green-500/10 font-semibold text-green-800 dark:text-green-400' => $policy[$field],
                                        'bg-gray-100 dark:bg-gray-700 font-medium text-gray-600 dark:text-gray-300' => ! $policy[$field],
                                    ])>{{ $policy[$field] ? '✓' : '✕' }} {{ $label }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Lockout --}}
                <h3 class="px-6 pt-3 pb-2 bg-gray-50 dark:bg-gray-700/40 border-b border-gray-100 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Lockout') }}</h3>

                @foreach ([
                    ['lockout_attempts', __('Number of attempts to lockout'), __('Failed logins in a row before the account locks.'), 1, 20, __('attempts')],
                    ['lockout_minutes', __('Number of minutes to lockout'), __('How long a locked account stays locked.'), 1, 1440, __('minutes')],
                ] as [$field, $label, $help, $min, $max, $unit])
                    <div class="{{ $rowClass }}">
                        <div class="flex-1 basis-72">
                            <label for="{{ $field }}" class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ $label }}</label>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $help }}</p>
                        </div>
                        <div class="basis-80">
                            @if ($editing)
                                <div class="flex items-center gap-2">
                                    <input id="{{ $field }}" type="number" min="{{ $min }}" max="{{ $max }}" wire:model="{{ $field }}" class="{{ $inputClass }}">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $unit }}</span>
                                </div>
                                @error($field) <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            @else
                                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $policy[$field] }} {{ $unit }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- History & sessions --}}
                <h3 class="px-6 pt-3 pb-2 bg-gray-50 dark:bg-gray-700/40 border-b border-gray-100 dark:border-gray-700 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('History & sessions') }}</h3>

                <div class="{{ $rowClass }}">
                    <div class="flex-1 basis-72">
                        <label for="password_history" class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('Password history') }}</label>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __("Users can't reuse their last N passwords. 0 turns it off.") }}</p>
                    </div>
                    <div class="basis-80">
                        @if ($editing)
                            <div class="flex items-center gap-2">
                                <input id="password_history" type="number" min="0" max="24" wire:model="password_history" class="{{ $inputClass }}">
                                {{-- Not __('passwords'): that key resolves to the whole lang/en/passwords.php array. --}}
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('previous passwords') }}</span>
                            </div>
                            @error('password_history') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @else
                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                {{ $policy['password_history'] > 0 ? __('Last :n passwords', ['n' => $policy['password_history']]) : __('Off') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="{{ $rowClass }}">
                    <div class="flex-1 basis-72">
                        <label for="session_timeout_minutes" class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('Session timeout') }}</label>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Idle time before a user is logged out automatically.') }}</p>
                    </div>
                    <div class="basis-80">
                        @if ($editing)
                            <div class="flex items-center gap-2">
                                <input id="session_timeout_minutes" type="number" min="5" max="1440" wire:model="session_timeout_minutes" class="{{ $inputClass }}">
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('minutes') }}</span>
                            </div>
                            @error('session_timeout_minutes') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @else
                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $policy['session_timeout_minutes'] }} {{ __('minutes') }}</span>
                        @endif
                    </div>
                </div>

                <div class="mx-6 my-4 flex items-start gap-2.5 rounded-md border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-3.5 py-3 text-sm text-amber-800 dark:text-amber-300">
                    <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                    <span>{{ __("Users whose password doesn't meet these rules can still log in, but must set a new password before they can use the app.") }}</span>
                </div>

                @if ($editing)
                    <div class="flex flex-wrap justify-between gap-3 px-6 py-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/40">
                        <button type="button" wire:click="resetToDefaults" class="min-h-[44px] px-4 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50">{{ __('Reset to defaults') }}</button>
                        <div class="flex gap-3">
                            <button type="button" wire:click="cancelEditing" class="min-h-[44px] px-4 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50">{{ __('Cancel') }}</button>
                            <button type="submit" class="min-h-[44px] px-5 rounded-md bg-indigo-600 text-sm font-semibold text-white hover:bg-indigo-500" wire:loading.attr="disabled">{{ __('Save policy') }}</button>
                        </div>
                    </div>
                @endif
            </form>

            <div x-show="saved" x-cloak role="status" class="px-6 py-3 border-t border-green-200 dark:border-green-500/20 bg-green-50 dark:bg-green-500/10 text-sm font-medium text-green-800 dark:text-green-300">
                {{ __('Policy saved.') }}
            </div>
        </section>
    @endif

    {{-- =========================== Locked Accounts =========================== --}}
    @if ($tab === 'locked')
        <section role="tabpanel" class="{{ $cardClass }} overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Locked accounts') }}</h2>
                <span class="rounded-full bg-amber-100 dark:bg-amber-500/10 px-3 py-1 text-sm font-semibold text-amber-800 dark:text-amber-400">{{ __(':n locked', ['n' => $stats['locked_accounts']]) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-2.5 text-left">{{ __('User') }}</th>
                            <th class="px-4 py-2.5 text-left">{{ __('Role') }}</th>
                            <th class="px-4 py-2.5 text-left">{{ __('Failed attempts') }}</th>
                            <th class="px-4 py-2.5 text-left">{{ __('Unlocks') }}</th>
                            <th class="px-4 py-2.5 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($this->lockedUsers as $user)
                            <tr wire:key="locked-{{ $user->id }}">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                                    <p class="text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ ucfirst($user->role->value) }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300 tabular-nums">{{ $user->failed_login_attempts }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300" title="{{ $user->locked_until->toDayDateTimeString() }}">{{ $user->locked_until->diffForHumans() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="unlock({{ $user->id }})" class="min-h-[36px] px-3.5 rounded-md border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50 dark:bg-indigo-500/10 text-sm font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Unlock') }}</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">{{ __('No accounts are locked right now.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- =========================== Active Sessions =========================== --}}
    @if ($tab === 'sessions')
        <section role="tabpanel" class="{{ $cardClass }} overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Active sessions') }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Signed-in sessions that have not timed out. Online means active in the last 5 minutes.') }}</p>
                @error('sessions') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            @if (! $this->usesDatabaseSessions())
                <p class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Session listing needs SESSION_DRIVER=database.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-2.5 text-left">{{ __('User') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Device') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('IP address') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Last active') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Status') }}</th>
                                <th class="px-4 py-2.5 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($this->sessions as $session)
                                <tr wire:key="session-{{ $session['key'] }}">
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $session['user']->name }}</p>
                                        <p class="text-gray-500 dark:text-gray-400">{{ $session['current'] ? __('This session') : ucfirst($session['user']->role->value) }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $session['device'] }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $session['ip_address'] ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $session['last_active']->diffForHumans() }}</td>
                                    <td class="px-4 py-3">
                                        @if ($session['online'])
                                            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-green-700 dark:text-green-400"><span aria-hidden="true" class="h-2 w-2 rounded-full bg-green-500"></span>{{ __('Online') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400"><span aria-hidden="true" class="h-2 w-2 rounded-full bg-gray-400"></span>{{ __('Idle') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @unless ($session['current'])
                                            <div class="flex justify-end gap-2">
                                                <button type="button" wire:click="revokeSession('{{ $session['key'] }}')" wire:confirm="{{ __('Sign :name out of this session?', ['name' => $session['user']->name]) }}" class="min-h-[36px] px-3 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Revoke') }}</button>
                                                <button type="button" wire:click="signOutEverywhere({{ $session['user']->id }})" wire:confirm="{{ __('Sign :name out of every session?', ['name' => $session['user']->name]) }}" class="min-h-[36px] px-3 rounded-md border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 text-sm font-semibold text-red-700 dark:text-red-400">{{ __('Sign out everywhere') }}</button>
                                            </div>
                                        @else
                                            <span class="block text-right text-gray-400">—</span>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">{{ __('No active sessions.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    {{-- =========================== Security Events =========================== --}}
    @if ($tab === 'events')
        @php
            $tzName = \App\Models\ApplicationSetting::current()->timezone;
            $tzName = in_array($tzName, timezone_identifiers_list(), true) ? $tzName : config('app.timezone');
            $counts = $this->eventCounts;
            $eventPeriods = ['24h' => __('Last 24 hours'), '7d' => __('Last 7 days'), '30d' => __('Last 30 days'), 'all' => __('All time')];
            $chipOn = 'bg-indigo-400 text-brand-ink';
            $chipOff = 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-gray-100';
        @endphp
        {{-- Refreshes itself every 30 seconds while this tab is on screen. --}}
        <section role="tabpanel" aria-labelledby="events-heading" class="space-y-4" wire:poll.30s.visible>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="events-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ __('Security events') }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('Sign-ins, refusals, threats and security changes. Updates every 30 seconds.') }}</p>
                </div>
                <a href="{{ $this->auditLogUrl() }}" wire:navigate class="text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300">{{ __('Open in Audit Log') }} →</a>
            </div>

            {{-- Toolbar: search, group chips, period --}}
            <div class="flex flex-wrap items-center gap-3">
                <label class="relative flex min-w-[220px] flex-1">
                    <span class="sr-only">{{ __('Search security events') }}</span>
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-3.5 h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="search" wire:model.live.debounce.400ms="eventSearch" placeholder="{{ __('Search by email, name or IP…') }}"
                           class="min-h-[44px] w-full border-gray-300 bg-white pl-10 text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 sm:text-sm">
                </label>

                <div role="group" aria-label="{{ __('Kind of event') }}" class="-mx-4 flex overflow-x-auto px-4 sm:mx-0 sm:px-0">
                    <div class="flex border border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800">
                        @foreach (\App\Support\AuditActions::SECURITY_GROUPS as $key => [$label])
                            <button type="button" wire:click="setEventGroup('{{ $key }}')" aria-pressed="{{ $eventGroup === $key ? 'true' : 'false' }}"
                                    class="flex min-h-[42px] shrink-0 items-center gap-1 whitespace-nowrap px-3.5 text-sm font-semibold {{ $eventGroup === $key ? $chipOn : $chipOff }}">
                                {{ __($label) }} <span class="font-medium opacity-80">{{ number_format($counts[$key]) }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <label class="flex items-center gap-2">
                    <span class="sr-only">{{ __('Period') }}</span>
                    <select wire:change="setEventPeriod($event.target.value)" class="min-h-[44px] border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                        @foreach ($eventPeriods as $key => $label)
                            <option value="{{ $key }}" @selected($eventPeriod === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <x-list.table :label="__('Security events')" min="860px"
                :columns="[
                    ['label' => __('Event'), 'w' => '130px'],
                    ['label' => __('What happened'), 'w' => '2.6fr'],
                    ['label' => __('Who'), 'w' => '1.2fr'],
                    ['label' => __('IP address'), 'w' => '1fr'],
                    ['label' => __('When'), 'w' => '1fr', 'align' => 'right'],
                ]"
                :empty="$eventSearch !== '' ? __('No events match “:q”.', ['q' => $eventSearch]) : __('No events of this kind in this period.')">
                @foreach ($events as $event)
                    @php
                        [$badge, $badgeClass] = $this->eventBadge($event->action);
                        $threat = \App\Support\AuditActions::isThreat($event->action);
                        $whoUrl = $event->user ? route('users.show', $event->user) : null;
                        $when = $event->created_at->copy()->setTimezone($tzName);
                    @endphp
                    <x-list.row wire:key="ev-{{ $event->id }}" :class="\Illuminate\Support\Arr::toCssClasses([
                        'border-l-4',
                        'border-l-red-600 bg-red-50/50 dark:border-l-red-500 dark:bg-red-500/5' => $threat,
                        'border-l-transparent' => ! $threat,
                    ])">
                        <x-list.cell :primary="true">
                            <span class="inline-block min-w-[96px] px-2 py-0.5 text-center text-xs font-bold {{ $badgeClass }}">{{ $badge }}</span>
                        </x-list.cell>
                        <x-list.cell class="col-span-2 md:col-span-1">
                            <span class="break-words text-gray-800 dark:text-gray-200">{{ $event->description }}</span>
                        </x-list.cell>
                        <x-list.cell :label="__('Who')">
                            @if ($event->isSystem())
                                <span class="text-gray-500 dark:text-gray-400">{{ __('System') }}</span>
                            @elseif ($whoUrl)
                                <a href="{{ $whoUrl }}" wire:navigate class="font-semibold text-gray-900 hover:underline dark:text-gray-100">{{ $event->actorName() }}</a>
                                @if ($event->user->trashed())
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('Deactivated') }}</span>
                                @endif
                            @endif
                        </x-list.cell>
                        <x-list.cell :label="__('IP address')">
                            <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ $event->ip_address ?? '—' }}</span>
                        </x-list.cell>
                        <x-list.cell :label="__('When')" align="right">
                            <span class="whitespace-nowrap text-gray-700 dark:text-gray-300" title="{{ $when->format('j M Y H:i:s') }}">{{ $event->created_at->diffForHumans() }}</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $when->format('j M, H:i') }}</span>
                        </x-list.cell>
                    </x-list.row>
                @endforeach
            </x-list.table>

            @if ($events->hasPages())
                <div>{{ $events->links() }}</div>
            @endif
        </section>
    @endif
</div>
