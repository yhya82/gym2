@use('App\Support\AuditActions')
@use('App\Support\DeviceName')
@use('App\Http\Controllers\AuditLogController')
@php
    $fieldClass = 'min-h-[44px] w-full border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100';
    $labelClass = 'mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300';
    $hasFilters = collect($filters)->except('signins')->filter()->isNotEmpty();
    $signinsHidden = ! $filters['signins'] && $filters['module'] !== 'auth' && ! $filters['events'];
    $rangeLabels = ['today' => __('Today'), '7d' => __('Last 7 days'), '30d' => __('Last 30 days')];
    // Quick-range links keep every other filter, drop typed dates and the page.
    $baseQuery = collect(request()->query())->except(['from', 'to', 'range', 'page'])->all();
@endphp

<x-app-layout :title="__('Audit Log')">
    <div class="space-y-4" x-data="{ exportOpen: false }">
        <x-page-intro :heading="__('Activity record')" :description="__('Every recorded action across users, members, plans, payments, expenses, settings and security. Entries are kept for :months months and cannot be edited or deleted.', ['months' => \App\Models\AuditLog::RETENTION_MONTHS])" />

        {{-- Export sits on its own, right-aligned, just above the filters. --}}
        <div class="flex justify-end">
            <button type="button" @click="exportOpen = true" aria-haspopup="dialog"
                    class="inline-flex min-h-[44px] items-center gap-2 bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800">
                <x-icon name="download" class="h-4 w-4" />
                {{ __('Export CSV') }}
            </button>
        </div>

        <form method="GET" action="{{ route('audit-logs.index') }}" class="border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
            {{-- Opened from the Security Center: the event group stays applied
                 (alongside the filters below) until it's removed here. --}}
            @if ($filters['events'])
                <input type="hidden" name="events" value="{{ $filters['events'] }}">
                <p class="mb-3 flex flex-wrap items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    {{ __('Showing security events:') }}
                    <span class="inline-flex items-center gap-1.5 bg-indigo-400 px-2.5 py-1 text-xs font-bold text-brand-ink">
                        {{ __(AuditActions::SECURITY_GROUPS[$filters['events']][0]) }}
                        <a href="{{ request()->fullUrlWithQuery(['events' => null, 'page' => null]) }}" aria-label="{{ __('Remove the security events filter') }}" class="text-base leading-none hover:opacity-70">&times;</a>
                    </span>
                </p>
            @endif
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-7">
                <div class="sm:col-span-2">
                    <label for="search" class="{{ $labelClass }}">{{ __('Search') }}</label>
                    <input id="search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('User, action, description or IP…') }}" class="{{ $fieldClass }}">
                </div>

                <div>
                    <label for="module" class="{{ $labelClass }}">{{ __('Module') }}</label>
                    <select id="module" name="module" class="{{ $fieldClass }}">
                        <option value="">{{ __('All modules') }}</option>
                        @foreach ($modules as $value => $label)
                            <option value="{{ $value }}" @selected($filters['module'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="action" class="{{ $labelClass }}">{{ __('Action') }}</label>
                    <select id="action" name="action" class="{{ $fieldClass }}">
                        <option value="">{{ __('All actions') }}</option>
                        @foreach ($actions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['action'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="user" class="{{ $labelClass }}">{{ __('User') }}</label>
                    <select id="user" name="user" class="{{ $fieldClass }}">
                        <option value="">{{ __('Everyone') }}</option>
                        <option value="system" @selected($filters['user'] === 'system')>{{ __('System (automatic)') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected($filters['user'] === $user->id)>
                                {{ $user->name }}{{ $user->trashed() ? ' ('.__('deactivated').')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2 lg:col-span-2">
                    <div>
                        <label for="from" class="{{ $labelClass }}">{{ __('From') }}</label>
                        <input id="from" type="date" name="from" value="{{ $filters['from']?->toDateString() }}" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label for="to" class="{{ $labelClass }}">{{ __('To') }}</label>
                        <input id="to" type="date" name="to" value="{{ $filters['to']?->toDateString() }}" class="{{ $fieldClass }}">
                    </div>
                </div>
            </div>

            @if ($errors->any())
                <p class="mt-2 text-sm text-red-700 dark:text-red-400">{{ $errors->first() }}</p>
            @endif

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <div role="group" aria-label="{{ __('Quick range') }}" class="flex border border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800">
                        @foreach (AuditLogController::RANGES as $key => $days)
                            <a href="{{ route('audit-logs.index', [...$baseQuery, 'range' => $key]) }}"
                               @if ($filters['range'] === $key) aria-current="true" @endif
                               @class([
                                   'flex min-h-[40px] items-center whitespace-nowrap px-3 text-sm font-semibold',
                                   'bg-indigo-400 text-brand-ink' => $filters['range'] === $key,
                                   'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-gray-100' => $filters['range'] !== $key,
                               ])>{{ $rangeLabels[$key] }}</a>
                        @endforeach
                    </div>

                    <label class="inline-flex min-h-[40px] items-center gap-2 text-sm font-medium text-gray-800 dark:text-gray-200">
                        <input type="checkbox" name="signins" value="1" @checked($filters['signins']) onchange="this.form.submit()"
                               class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600">
                        {{ __('Show sign-ins') }}
                    </label>
                </div>

                <div class="flex items-center gap-3">
                    @if ($hasFilters || $filters['signins'])
                        <a href="{{ route('audit-logs.index') }}" class="text-sm font-semibold text-gray-700 hover:underline dark:text-gray-300">{{ __('Clear filters') }}</a>
                    @endif
                    <button type="submit" class="min-h-[44px] bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700">{{ __('Apply') }}</button>
                </div>
            </div>
        </form>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ trans_choice(':count entry|:count entries', $logs->total()) }}{{ $hasFilters ? ' '.__('match the current filter') : '' }}
            @if ($signinsHidden)
                · {{ __('sign-ins hidden') }}
                <a href="{{ route('audit-logs.index', [...collect(request()->query())->except('page')->all(), 'signins' => 1]) }}" class="font-semibold text-indigo-700 hover:underline dark:text-indigo-300">{{ __('Show them') }}</a>
            @endif
            · {{ __('Times in :tz', ['tz' => $tz]) }}
        </p>

        <x-list.table :label="__('Audit log entries')" min="980px"
            :columns="[['label' => __('Date'), 'w' => '1.1fr'], ['label' => __('User'), 'w' => '1.2fr'], ['label' => __('Module'), 'w' => '.9fr'], ['label' => __('Action'), 'w' => '.9fr'], ['label' => __('Description'), 'w' => '2.6fr'], ['label' => __('Device · IP'), 'w' => '1.2fr']]"
            :empty="__('No audit log entries found.')">
            @foreach ($logs as $log)
                @php
                    $local = $log->created_at->copy()->setTimezone($tz);
                    $changes = $log->changes ?? [];
                    $subjectUrl = $log->subject_type ? $log->subjectUrl() : null;
                @endphp
                <x-list.row x-data="{ open: false }" class="md:!items-start">
                    <x-list.cell :label="__('Date')" class="order-2 whitespace-nowrap text-gray-700 dark:text-gray-200 md:order-none" title="{{ $local->toDayDateTimeString() }} ({{ $tz }})">{{ $local->format('j M Y H:i') }}</x-list.cell>
                    <x-list.cell :label="__('User')" class="order-3 text-gray-900 dark:text-gray-100 md:order-none">
                        @if ($log->isSystem())
                            <span class="inline-block bg-gray-100 px-1.5 py-0.5 text-xs font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ __('System') }}</span>
                        @else
                            {{ $log->user?->name }}
                            @if ($log->user?->trashed())
                                <span class="text-xs text-gray-500 dark:text-gray-400">({{ __('deactivated') }})</span>
                            @endif
                        @endif
                    </x-list.cell>
                    <x-list.cell :label="__('Module')" class="order-4 md:order-none">
                        <span class="inline-block bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ AuditActions::moduleLabel($log->module) }}</span>
                    </x-list.cell>
                    <x-list.cell :label="__('Action')" class="order-5 md:order-none">
                        <span class="inline-block px-2 py-0.5 text-xs font-bold {{ AuditActions::badgeClasses($log->action) }}">{{ AuditActions::label($log->action) }}</span>
                    </x-list.cell>
                    <x-list.cell primary class="order-1 !pr-0 md:order-none">
                        <p class="break-words text-gray-800 dark:text-gray-100">{{ $log->description }}</p>
                        @if ($changes || $subjectUrl)
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold">
                                @if ($changes)
                                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open"
                                            aria-controls="changes-{{ $log->id }}"
                                            class="inline-flex items-center gap-1 text-indigo-700 hover:underline dark:text-indigo-300">
                                        <span x-text="open ? @js(__('Hide changes')) : @js(trans_choice('Show change|Show :count changes', count($changes)))">{{ trans_choice('Show change|Show :count changes', count($changes)) }}</span>
                                        <svg class="h-3 w-3 transition-transform" x-bind:class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                                    </button>
                                @endif
                                @if ($subjectUrl)
                                    <a href="{{ $subjectUrl }}" class="text-gray-700 hover:text-indigo-700 hover:underline dark:text-gray-300 dark:hover:text-indigo-300">{{ __('Open record') }} →</a>
                                @endif
                            </div>
                        @endif
                    </x-list.cell>
                    <x-list.cell :label="__('Device · IP')" class="order-6 whitespace-nowrap md:order-none">
                        @if ($log->user_agent)
                            <span class="block text-xs text-gray-800 dark:text-gray-200">{{ DeviceName::from($log->user_agent) }}</span>
                        @endif
                        <span class="block font-mono text-xs text-gray-500 dark:text-gray-400">{{ $log->ip_address ?? '—' }}</span>
                    </x-list.cell>

                    @if ($changes)
                        {{-- Before / After, across the whole row --}}
                        <div id="changes-{{ $log->id }}" x-show="open" x-cloak class="order-last col-span-2 md:col-span-full">
                            <div class="ml-auto max-w-3xl overflow-hidden border border-gray-200 dark:border-gray-700">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-gray-100 text-left text-gray-900 dark:bg-gray-900/40 dark:text-gray-100">
                                        <tr>
                                            <th class="w-1/4 px-3 py-2 font-semibold">{{ __('Field') }}</th>
                                            <th class="px-3 py-2 font-semibold">{{ __('Before') }}</th>
                                            <th class="px-3 py-2 font-semibold">{{ __('After') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach ($changes as $field => $change)
                                            <tr>
                                                <th scope="row" class="px-3 py-2 text-left font-semibold text-gray-800 dark:text-gray-200">{{ AuditActions::fieldLabel($field) }}</th>
                                                <td class="break-all px-3 py-2">
                                                    @if (($change['old'] ?? null) === null || $change['old'] === '')
                                                        <span class="text-gray-500 dark:text-gray-400">{{ __('empty') }}</span>
                                                    @else
                                                        <span class="bg-red-50 px-1.5 py-0.5 text-red-800 line-through decoration-red-300 dark:bg-red-500/10 dark:text-red-300">{{ $change['old'] }}</span>
                                                    @endif
                                                </td>
                                                <td class="break-all px-3 py-2">
                                                    @if (($change['new'] ?? null) === null || $change['new'] === '')
                                                        <span class="text-gray-500 dark:text-gray-400">{{ __('empty') }}</span>
                                                    @else
                                                        <span class="bg-green-50 px-1.5 py-0.5 text-green-800 dark:bg-green-500/10 dark:text-green-300">{{ $change['new'] }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </x-list.row>
            @endforeach
        </x-list.table>

        {{ $logs->links() }}

        {{-- Export: confirm first; the file follows the current filter --}}
        <template x-teleport="body">
            <div x-show="exportOpen" x-cloak @keydown.escape.window="exportOpen = false">
                <x-confirm-dialog tone="green" trap="exportOpen" :title="__('Export the audit log to CSV?')"
                                  :note="__('The export itself is recorded in the audit log.')">
                    {{ trans_choice(':count entry matches the current filter.|:count entries match the current filter.', $logs->total()) }}
                    <x-slot:footer>
                        <button type="button" @click="exportOpen = false" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                        <a href="{{ route('audit-logs.export', request()->except('page')) }}" @click="exportOpen = false" class="inline-flex min-h-[44px] items-center bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800">{{ __('Export CSV') }}</a>
                    </x-slot:footer>
                </x-confirm-dialog>
            </div>
        </template>
    </div>
</x-app-layout>
