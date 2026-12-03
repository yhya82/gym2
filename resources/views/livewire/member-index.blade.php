@php
    $isAdmin = auth()->user()->role === \App\Enums\UserRole::Admin;
    $currency = \App\Models\ApplicationSetting::current()->currency;
    $counts = $this->counts;
    $today = now()->startOfDay();

    $chips = array_filter([
        'all' => __('All'),
        'active' => __('Active'),
        'expired' => __('Expired'),
        'owing' => __('Owing'),
        'archived' => isset($counts['archived']) ? __('Archived') : null,
    ]);

    // Everything one row (or phone card) shows, worked out once.
    $rowFor = function (\App\Models\Member $member) use ($currency, $today) {
        $sub = $member->currentSubscription;
        $state = $member->trashed() ? 'archived' : $member->status->value;
        $days = $sub?->expiry_date ? (int) $today->diffInDays($sub->expiry_date->copy()->startOfDay(), false) : null;

        return [
            'state' => $state,
            'plan' => $sub?->plan?->plan_name ?? '—',
            'price' => $sub ? $currency.' '.number_format($sub->plan_price, 2) : '—',
            'paid' => $sub ? $currency.' '.number_format($sub->amount_paid, 2) : '—',
            // Owed: the same rule as the Owing filter and the dashboard.
            'owed' => $sub && ! $member->trashed() && $sub->status === \App\Enums\MembershipStatus::Active && $sub->balance > 0
                ? $currency.' '.number_format($sub->balance, 2) : null,
            'start' => $sub?->start_date?->format('j M Y') ?? '—',
            'expiry' => $sub?->expiry_date?->format('j M Y') ?? '—',
            'relative' => match (true) {
                $days === null => null,
                $days > 0 => trans_choice('in :count day|in :count days', $days),
                $days === 0 => __('today'),
                default => trans_choice(':count day ago|:count days ago', abs($days)),
            },
            'overdue' => $days !== null && $days < 0,
        ];
    };

    $badge = [
        'active' => ['label' => __('Active'), 'class' => 'bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-300', 'dot' => 'bg-green-700 dark:bg-green-400'],
        'expired' => ['label' => __('Expired'), 'class' => 'bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300', 'dot' => 'bg-red-700 dark:bg-red-400'],
        'archived' => ['label' => __('Archived'), 'class' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200', 'dot' => 'bg-gray-500'],
    ];

    $cols = 'grid-cols-[minmax(0,1.5fr)_minmax(0,1.3fr)_minmax(0,.8fr)_minmax(0,.9fr)_minmax(0,1.1fr)_minmax(0,.9fr)_minmax(0,1fr)_minmax(0,1.1fr)_72px]';
@endphp

<div class="space-y-4" x-data="{ exportOpen: false }">
    <x-page-intro :heading="__('All members')" :description="__('Everyone registered at the gym. Search by name or phone, or filter by status.')">
        @if ($isAdmin)
            <button type="button" @click="exportOpen = true" aria-haspopup="dialog"
                    class="inline-flex min-h-[44px] items-center gap-2 bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800">
                <x-icon name="download" class="h-4 w-4" />
                {{ __('Export CSV') }}
            </button>
        @endif
        <button type="button" wire:click="$dispatch('create-member')"
                class="inline-flex min-h-[44px] items-center gap-2 bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700">
            <x-icon name="plus" class="h-4 w-4" />
            {{ __('Create member') }}
        </button>
    </x-page-intro>

    {{-- Search + status chips (with counts for the current search) --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <label class="relative flex min-w-[220px] flex-1">
            <span class="sr-only">{{ __('Search members') }}</span>
            <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-3.5 h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search by name or phone…') }}"
                   class="min-h-[44px] w-full border-gray-300 bg-white pl-10 text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 sm:text-sm">
        </label>

        <div role="group" aria-label="{{ __('Filter by status') }}" class="-mx-4 flex overflow-x-auto px-4 sm:mx-0 sm:px-0">
            <div class="flex border border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800">
                @foreach ($chips as $key => $label)
                    <button type="button" wire:click="setStatus('{{ $key }}')" aria-pressed="{{ $status === $key ? 'true' : 'false' }}"
                            @class([
                                'min-h-[42px] shrink-0 whitespace-nowrap px-3.5 text-sm font-semibold',
                                'bg-indigo-400 text-brand-ink' => $status === $key,
                                'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-gray-100' => $status !== $key,
                            ])>
                        {{ $label }} <span class="font-medium opacity-80">{{ $counts[$key] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="search,setStatus,gotoPage,nextPage,previousPage">
        {{-- Desktop / tablet: the table (scrolls sideways in its box when narrow) --}}
        <div class="hidden overflow-x-auto border border-gray-200 border-t-[3px] border-t-indigo-500 bg-white dark:border-gray-700 dark:border-t-indigo-500 dark:bg-gray-800 md:block">
            <div class="min-w-[1060px]" role="table" aria-label="{{ __('Members') }}">
                <div role="row" class="grid {{ $cols }} gap-3 bg-gray-100 px-5 py-3 text-xs font-semibold uppercase tracking-[.06em] text-gray-900 dark:bg-gray-900/60 dark:text-gray-100">
                    <span role="columnheader">{{ __('Name') }}</span>
                    <span role="columnheader">{{ __('Phone') }}</span>
                    <span role="columnheader">{{ __('Plan') }}</span>
                    <span role="columnheader" class="text-right">{{ __('Plan price') }}</span>
                    <span role="columnheader" class="text-right">{{ __('Amount paid') }}</span>
                    <span role="columnheader">{{ __('Status') }}</span>
                    <span role="columnheader">{{ __('Start date') }}</span>
                    <span role="columnheader">{{ __('Expiry') }}</span>
                    <span role="columnheader" class="text-right">{{ __('Actions') }}</span>
                </div>

                @forelse ($this->members as $member)
                    @php $row = $rowFor($member); @endphp
                    <div role="row" wire:key="member-row-{{ $member->id }}" class="grid {{ $cols }} items-center gap-3 border-t border-gray-200 px-5 py-3 text-sm dark:border-gray-700">
                        <a role="cell" href="{{ route('members.show', $member) }}" wire:navigate class="truncate font-semibold text-gray-900 hover:text-indigo-700 dark:text-gray-100 dark:hover:text-indigo-300">{{ $member->full_name }}</a>
                        <span role="cell" class="whitespace-nowrap text-gray-600 dark:text-gray-300">{{ $member->phone_number_formatted }}</span>
                        <span role="cell" class="truncate text-gray-700 dark:text-gray-200">{{ $row['plan'] }}</span>
                        <span role="cell" class="whitespace-nowrap text-right tabular-nums text-gray-700 dark:text-gray-200">{{ $row['price'] }}</span>
                        <span role="cell" class="whitespace-nowrap text-right tabular-nums">
                            <span class="block text-gray-900 dark:text-gray-100">{{ $row['paid'] }}</span>
                            @if ($row['owed'])
                                <span class="block text-xs font-bold text-orange-800 dark:text-orange-400">{{ __(':amount owed', ['amount' => $row['owed']]) }}</span>
                                <button type="button" x-on:click="$dispatch('record-payment', { memberId: {{ $member->id }} })"
                                        aria-label="{{ __('Collect :amount from :name', ['amount' => $row['owed'], 'name' => $member->full_name]) }}"
                                        class="mt-1 inline-flex min-h-[28px] items-center bg-green-700 px-2.5 text-xs font-bold text-white hover:bg-green-800 dark:bg-green-500/20 dark:text-green-300 dark:hover:bg-green-500/30">{{ __('Collect') }}</button>
                            @endif
                        </span>
                        <span role="cell">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-xs font-bold {{ $badge[$row['state']]['class'] }}">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full {{ $badge[$row['state']]['dot'] }}"></span>{{ $badge[$row['state']]['label'] }}
                            </span>
                        </span>
                        <span role="cell" class="whitespace-nowrap text-gray-700 dark:text-gray-200">{{ $row['start'] }}</span>
                        <span role="cell" class="whitespace-nowrap">
                            <span class="block text-gray-900 dark:text-gray-100">{{ $row['expiry'] }}</span>
                            @if ($row['relative'])
                                <span @class(['block text-xs font-semibold', 'text-red-700 dark:text-red-400' => $row['overdue'], 'text-gray-500 dark:text-gray-400' => ! $row['overdue']])>{{ $row['relative'] }}</span>
                            @endif
                        </span>
                        <span role="cell">@include('livewire.partials.member-row-menu', ['member' => $member])</span>
                    </div>
                @empty
                    @include('livewire.partials.member-index-empty')
                @endforelse
            </div>
        </div>

        {{-- Phones: one card per member --}}
        <div class="flex flex-col gap-2 md:hidden">
            @forelse ($this->members as $member)
                @php $row = $rowFor($member); @endphp
                <article wire:key="member-card-{{ $member->id }}" @class([
                    'flex items-start gap-2.5 border border-l-[3px] border-gray-200 bg-white py-3 pl-3.5 pr-2 dark:border-gray-700 dark:bg-gray-800',
                    'border-l-orange-600' => $row['owed'],
                    'border-l-green-700' => ! $row['owed'] && $row['state'] === 'active',
                    'border-l-red-700' => ! $row['owed'] && $row['state'] === 'expired',
                    'border-l-gray-400' => $row['state'] === 'archived',
                ])>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('members.show', $member) }}" wire:navigate class="font-bold text-gray-900 dark:text-gray-100">{{ $member->full_name }}</a>
                            <span class="px-1.5 py-px text-[11px] font-bold {{ $badge[$row['state']]['class'] }}">{{ $badge[$row['state']]['label'] }}</span>
                        </div>
                        <span class="block text-[13px] text-gray-600 dark:text-gray-300">{{ $member->phone_number_formatted }}</span>
                        <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-[13px]">
                            <div><dt class="inline text-gray-500 dark:text-gray-400">{{ __('Plan') }}</dt> <dd class="inline font-semibold text-gray-900 dark:text-gray-100">{{ $row['plan'] }}</dd></div>
                            <div><dt class="inline text-gray-500 dark:text-gray-400">{{ __('Price') }}</dt> <dd class="inline font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $row['price'] }}</dd></div>
                            <div><dt class="inline text-gray-500 dark:text-gray-400">{{ __('Started') }}</dt> <dd class="inline font-semibold text-gray-900 dark:text-gray-100">{{ $row['start'] }}</dd></div>
                            <div><dt class="inline text-gray-500 dark:text-gray-400">{{ __('Paid') }}</dt> <dd class="inline font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $row['paid'] }}</dd></div>
                        </dl>
                        <p class="mt-1 text-[13px]">
                            <span class="text-gray-500 dark:text-gray-400">{{ __('Expires') }}</span>
                            <b class="font-semibold text-gray-900 dark:text-gray-100">{{ $row['expiry'] }}</b>
                            @if ($row['relative'])
                                <span @class(['font-semibold', 'text-red-700 dark:text-red-400' => $row['overdue'], 'text-gray-500 dark:text-gray-400' => ! $row['overdue']])>· {{ $row['relative'] }}</span>
                            @endif
                        </p>
                        @if ($row['owed'])
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="inline-block bg-orange-100 px-2 py-0.5 text-xs font-bold text-orange-800 dark:bg-orange-500/15 dark:text-orange-300">{{ __('Owes :amount', ['amount' => $row['owed']]) }}</span>
                                <button type="button" x-on:click="$dispatch('record-payment', { memberId: {{ $member->id }} })"
                                        aria-label="{{ __('Collect :amount from :name', ['amount' => $row['owed'], 'name' => $member->full_name]) }}"
                                        class="inline-flex min-h-[36px] items-center bg-green-700 px-3 text-xs font-bold text-white hover:bg-green-800 dark:bg-green-500/20 dark:text-green-300 dark:hover:bg-green-500/30">{{ __('Collect') }}</button>
                            </div>
                        @endif
                    </div>
                    @include('livewire.partials.member-row-menu', ['member' => $member])
                </article>
            @empty
                <div class="border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                    @include('livewire.partials.member-index-empty')
                </div>
            @endforelse
        </div>
    </div>

    {{ $this->members->links() }}

    {{-- Export: confirm first; the file follows the current filter and search --}}
    @if ($isAdmin)
        <template x-teleport="body">
            <div x-show="exportOpen" x-cloak @keydown.escape.window="exportOpen = false">
                <x-confirm-dialog tone="green" trap="exportOpen" :title="__('Export members to CSV?')"
                                  :note="__('The file holds names and phone numbers. The export is recorded in the audit log.')">
                    {{ trans_choice(':count member matches the current filter.|:count members match the current filter.', $this->members->total()) }}
                    <x-slot:footer>
                        <button type="button" @click="exportOpen = false" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                        <a href="{{ $this->exportUrl() }}" @click="exportOpen = false" class="inline-flex min-h-[44px] items-center bg-green-700 px-4 text-sm font-bold text-white hover:bg-green-800">{{ __('Export CSV') }}</a>
                    </x-slot:footer>
                </x-confirm-dialog>
            </div>
        </template>
    @endif

    {{-- Archive: confirm first (Livewire state, set only after the policy check) --}}
    @if ($archiving = $this->archiving)
        <x-confirm-dialog :title="__('Archive :name?', ['name' => $archiving->full_name])"
                          :note="__('Their membership and payment history are kept. An Admin can restore them from the Archived filter.')"
                          wire:key="archive-dialog-{{ $archiving->id }}" class="!mt-0" x-on:keydown.escape.window="$wire.cancelArchive()">
            {{ __('They disappear from the member list and can’t be renewed until restored.') }}
            <x-slot:footer>
                <button type="button" wire:click="cancelArchive" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                <button type="button" wire:click="confirmArchive" class="min-h-[44px] bg-red-700 px-4 text-sm font-bold text-white hover:bg-red-800">{{ __('Archive member') }}</button>
            </x-slot:footer>
        </x-confirm-dialog>
    @endif

    <livewire:member-form />
    <livewire:renewal-modal />
    <livewire:record-payment-modal />
</div>
