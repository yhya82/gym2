@php
    $field = 'block min-h-[44px] w-full border-gray-300 bg-white text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 sm:text-sm';
    $btnGhost = 'inline-flex min-h-[44px] items-center justify-center border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700';
    $btnGreen = 'inline-flex min-h-[44px] items-center justify-center gap-2 bg-green-700 px-5 text-sm font-bold text-white hover:bg-green-800 disabled:opacity-50';
    $member = $this->member;
    $sub = $member?->currentSubscription;
    $state = $this->state;
@endphp

<div>
    <x-modal name="record-payment" maxWidth="lg" focusable>
        <div class="p-6">
            {{-- ============================ Done ============================ --}}
            @if ($done)
                <div class="text-center">
                    <span aria-hidden="true" class="mx-auto flex h-12 w-12 items-center justify-center bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300"><x-icon name="check-circle" class="h-6 w-6" /></span>
                    <h2 class="mt-3 text-lg font-extrabold tracking-tight text-gray-900 dark:text-gray-100" role="status">{{ __('Payment recorded') }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        {{ __(':amount from :name.', ['amount' => $done['amount'], 'name' => $done['name']]) }}
                        @if ($done['balance'])
                            {{ __('They still owe :amount.', ['amount' => $done['balance']]) }}
                        @else
                            {{ __('Paid in full.') }}
                        @endif
                    </p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        @if ($canPick)
                            <button type="button" wire:click="back" class="{{ $btnGhost }}">{{ $owingOnly ? __('Collect from someone else') : __('Record another') }}</button>
                        @endif
                        <button type="button" x-on:click="$dispatch('close-modal', 'record-payment')" class="inline-flex min-h-[44px] items-center bg-indigo-600 px-5 text-sm font-bold text-white hover:bg-indigo-700">{{ __('Done') }}</button>
                    </div>
                </div>

            {{-- ========================= Pick a member ========================= --}}
            @elseif ($state === 'pick')
                <h2 class="text-lg font-extrabold tracking-tight text-gray-900 dark:text-gray-100">{{ $owingOnly ? __('Collect a balance') : __('Record a payment') }}</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    @if ($this->owingTotal['members'] > 0)
                        {{ trans_choice(':count member owes :amount in total.|:count members owe :amount in total.', $this->owingTotal['members'], ['amount' => $this->money($this->owingTotal['amount'])]) }}
                    @else
                        {{ __('Nobody owes anything right now.') }}
                    @endif
                </p>

                <label class="relative mt-4 flex">
                    <span class="sr-only">{{ __('Search members') }}</span>
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-3.5 h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by name or phone…') }}" class="{{ $field }} pl-10">
                </label>

                <ul class="mt-3 max-h-[50vh] divide-y divide-gray-200 overflow-y-auto border border-gray-200 dark:divide-gray-700 dark:border-gray-700" aria-label="{{ __('Members') }}">
                    @forelse ($this->candidates as $candidate)
                        @php
                            $cSub = $candidate->currentSubscription;
                            $owes = $cSub && $cSub->status === \App\Enums\MembershipStatus::Active && $cSub->balance > 0;
                        @endphp
                        <li wire:key="pick-{{ $candidate->id }}">
                            <button type="button" wire:click="choose({{ $candidate->id }})" class="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-gray-50 focus:bg-gray-50 focus:outline-none dark:hover:bg-gray-700/50 dark:focus:bg-gray-700/50">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold text-gray-900 dark:text-gray-100">{{ $candidate->full_name }}</span>
                                    <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $candidate->phone_number_formatted }} · {{ $cSub?->plan?->plan_name ?? __('No plan') }}</span>
                                </span>
                                @if ($owes)
                                    <span class="shrink-0 bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800 dark:bg-red-500/15 dark:text-red-300">{{ __('Owes :amount', ['amount' => $this->money($cSub->balance)]) }}</span>
                                @elseif ($candidate->status === \App\Enums\MembershipStatus::Expired)
                                    <span class="shrink-0 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('Expired') }}</span>
                                @else
                                    <span class="shrink-0 text-xs font-semibold text-green-700 dark:text-green-400">{{ __('Paid up') }}</span>
                                @endif
                                <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-gray-400" />
                            </button>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            {{ $search !== '' ? __('No members match “:q”.', ['q' => $search]) : __('No members owe anything.') }}
                        </li>
                    @endforelse
                </ul>

                @php $total = $this->matchCount; @endphp
                @if ($total > $this->candidates->count())
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Showing :shown of :total. Search by name or phone to find the others.', ['shown' => $this->candidates->count(), 'total' => $total]) }}
                    </p>
                @endif

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                    {{-- The full list; closes the box on the way --}}
                    <a href="{{ $this->membersListUrl() }}" wire:navigate x-on:click="$dispatch('close-modal', 'record-payment')"
                       class="text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300">
                        @if ($owingOnly && $total > 0)
                            {{ trans_choice('Open in the Members list →|See all :count in the Members list →', $total, ['count' => $total]) }}
                        @else
                            {{ __('Open the Members list →') }}
                        @endif
                    </a>
                    <button type="button" x-on:click="$dispatch('close-modal', 'record-payment')" class="{{ $btnGhost }}">{{ __('Cancel') }}</button>
                </div>

            {{-- ===================== One member: pay or why not ===================== --}}
            @else
                <div class="flex items-start gap-3">
                    @if ($canPick)
                        <button type="button" wire:click="back" aria-label="{{ __('Back to the member list') }}" class="-ml-1 flex h-9 w-9 shrink-0 items-center justify-center text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-100">
                            <x-icon name="chevron-right" class="h-5 w-5 rotate-180" />
                        </button>
                    @endif
                    <div class="min-w-0">
                        <h2 class="text-lg font-extrabold tracking-tight text-gray-900 dark:text-gray-100">{{ __('Record payment') }}</h2>
                        <p class="truncate text-sm text-gray-600 dark:text-gray-400">
                            <a href="{{ route('members.show', $member->id) }}" wire:navigate class="font-semibold text-gray-900 hover:underline dark:text-gray-100">{{ $member->full_name }}</a>
                            @if ($sub?->plan)
                                · {{ $sub->plan->plan_name }}
                            @endif
                        </p>
                    </div>
                </div>

                @if ($sub)
                    <dl class="mt-4 grid grid-cols-3 border border-gray-200 bg-gray-50 text-center dark:border-gray-700 dark:bg-gray-900/40">
                        <div class="px-3 py-2.5">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Price') }}</dt>
                            <dd class="mt-0.5 font-bold tabular-nums text-gray-900 dark:text-gray-100">{{ $this->money($sub->plan_price) }}</dd>
                        </div>
                        <div class="border-l border-gray-200 px-3 py-2.5 dark:border-gray-700">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Paid') }}</dt>
                            <dd class="mt-0.5 font-bold tabular-nums text-gray-900 dark:text-gray-100">{{ $this->money($sub->amount_paid) }}</dd>
                        </div>
                        <div class="border-l border-gray-200 px-3 py-2.5 dark:border-gray-700">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Owes') }}</dt>
                            <dd @class(['mt-0.5 font-extrabold tabular-nums', 'text-red-700 dark:text-red-400' => $sub->balance > 0, 'text-green-700 dark:text-green-400' => $sub->balance <= 0])>{{ $this->money($sub->balance) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __(':start to :end', ['start' => $sub->start_date?->format('j M Y'), 'end' => $sub->expiry_date?->format('j M Y')]) }}
                    </p>
                @endif

                @if ($state === 'pay')
                    <form wire:submit="record" class="mt-4 space-y-4">
                        <fieldset>
                            <legend class="sr-only">{{ __('How much') }}</legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (['full' => __('Pay in full'), 'part' => __('Part payment')] as $value => $label)
                                    <label class="relative flex min-h-[44px] cursor-pointer items-center justify-center border border-gray-300 px-3 text-sm font-semibold text-gray-700 has-[:checked]:border-2 has-[:checked]:border-green-700 has-[:checked]:bg-green-50 has-[:checked]:text-green-800 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500 dark:border-gray-600 dark:text-gray-200 dark:has-[:checked]:border-green-500 dark:has-[:checked]:bg-green-500/10 dark:has-[:checked]:text-green-300">
                                        <input type="radio" wire:model.live="mode" value="{{ $value }}" class="sr-only">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        @if ($mode === 'part')
                            <div>
                                <label for="rp-amount" class="block text-sm font-semibold text-gray-800 dark:text-gray-200">{{ __('Amount') }}</label>
                                <div class="relative mt-1.5">
                                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-semibold text-gray-500 dark:text-gray-400">{{ \App\Models\ApplicationSetting::current()->currency }}</span>
                                    <input id="rp-amount" type="text" inputmode="decimal" wire:model="amount" autocomplete="off" placeholder="0.00"
                                           x-init="$nextTick(() => $el.focus())"
                                           @error('amount') aria-invalid="true" aria-describedby="rp-amount-error" @enderror
                                           @class([$field, 'pl-14 tabular-nums', '!border-2 !border-red-700 !bg-red-50 dark:!bg-red-500/10' => $errors->has('amount')])>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Up to :amount.', ['amount' => $this->money($sub->balance)]) }}</p>
                            </div>
                        @endif

                        @error('amount')
                            <p id="rp-amount-error" role="alert" class="text-sm font-semibold text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-wrap justify-end gap-2 pt-1">
                            <button type="button" x-on:click="$dispatch('close-modal', 'record-payment')" class="{{ $btnGhost }}">{{ __('Cancel') }}</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="record" class="{{ $btnGreen }}">
                                <span wire:loading.remove wire:target="record">
                                    {{ $mode === 'full' ? __('Record :amount', ['amount' => $this->money($sub->balance)]) : __('Record payment') }}
                                </span>
                                <span wire:loading wire:target="record">{{ __('Recording…') }}</span>
                            </button>
                        </div>
                    </form>
                @else
                    {{-- Why no payment can be taken, and what to do instead --}}
                    <div @class([
                        'mt-4 border-l-4 px-4 py-3 text-sm',
                        'border-green-700 bg-green-50 text-green-900 dark:bg-green-500/10 dark:text-green-200' => $state === 'paid',
                        'border-orange-600 bg-orange-50 text-orange-900 dark:bg-orange-500/10 dark:text-orange-200' => $state !== 'paid',
                    ])>
                        @switch($state)
                            @case('paid') {{ __('Nothing is owed on this membership. It’s paid in full.') }} @break
                            @case('expired') {{ __('This membership has expired, so no more payments can go against it. Renew it to start a new period, with its first payment.') }} @break
                            @case('archived') {{ __('This member is archived. An Admin can restore them before any payment is taken.') }} @break
                            @default {{ __('This member has no membership to pay for yet.') }}
                        @endswitch
                    </div>
                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <button type="button" x-on:click="$dispatch('close-modal', 'record-payment')" class="{{ $btnGhost }}">{{ __('Close') }}</button>
                        @if ($state === 'expired' || $state === 'none')
                            <button type="button" wire:click="renewInstead" class="{{ $btnGreen }}">{{ __('Renew instead') }}</button>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </x-modal>
</div>
