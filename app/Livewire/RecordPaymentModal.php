<?php

namespace App\Livewire;

use App\Enums\MembershipStatus;
use App\Exceptions\PaymentExceedsBalanceException;
use App\Exceptions\SubscriptionNotActiveException;
use App\Models\ApplicationSetting;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\PaymentService;
use App\Support\MoneyRules;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * "Record payment" from anywhere — the Members list (Collect / ⋯ menu) and
 * the dashboard (Record payment, Outstanding › Collect) — so staff don't
 * have to open each member's page to take a top-up.
 *
 * Three steps in one box:
 * - pick: search for a member (owing members first, or only them);
 * - pay: the member's balance, Pay in full / Part payment;
 * - done: confirmation, with "Collect another" back to the list.
 *
 * Same rules as the member page (PaymentService): active membership only,
 * never more than the balance, nothing for archived members. An expired
 * member is offered "Renew instead".
 */
class RecordPaymentModal extends Component
{
    /** Members listed in the search step; the rest are a search or a link away. */
    public const LIMIT = 5;

    #[Locked]
    public ?int $memberId = null;

    /** Opened without a member: the box starts with a member search. */
    #[Locked]
    public bool $canPick = false;

    public bool $owingOnly = false;

    public string $search = '';

    public string $mode = 'full';

    public string $amount = '';

    /** @var array{amount: string, name: string, balance: string}|null */
    public ?array $done = null;

    #[On('record-payment')]
    public function open(?int $memberId = null, bool $owingOnly = false): void
    {
        Gate::authorize('create', Payment::class);

        $this->reset(['memberId', 'search', 'mode', 'amount', 'done']);
        $this->resetErrorBag();
        $this->canPick = $memberId === null;
        $this->owingOnly = $owingOnly;

        if ($memberId !== null) {
            $this->choose($memberId);
        }

        $this->dispatch('open-modal', 'record-payment');
    }

    public function choose(int $memberId): void
    {
        $member = Member::findOrFail($memberId);

        $this->memberId = $member->id;
        $this->mode = 'full';
        $this->amount = '';
        $this->done = null;
        $this->resetErrorBag();
        unset($this->member);
    }

    /** Back to the member search (only when the box was opened with one). */
    public function back(): void
    {
        if ($this->canPick) {
            $this->memberId = null;
            $this->done = null;
            $this->resetErrorBag();
        }
    }

    public function updatedMode(): void
    {
        $this->resetErrorBag('amount');

        if ($this->mode !== 'part') {
            $this->mode = 'full';
        }
    }

    #[Computed]
    public function member(): ?Member
    {
        return $this->memberId
            ? Member::withTrashed()->with('currentSubscription.plan')->find($this->memberId)
            : null;
    }

    /**
     * What the box can do for this member: pay, or explain why not.
     */
    #[Computed]
    public function state(): string
    {
        $member = $this->member;
        $sub = $member?->currentSubscription;

        return match (true) {
            $member === null => 'pick',
            $member->trashed() => 'archived',
            $sub === null => 'none',
            $sub->status !== MembershipStatus::Active => 'expired',
            bccomp((string) $sub->balance, '0', 2) <= 0 => 'paid',
            default => 'pay',
        };
    }

    /**
     * The member search: owing members first (biggest balance first), then
     * everyone else alphabetically, unless only owing members were asked for.
     *
     * @return Collection<int, Member>
     */
    #[Computed]
    public function candidates(): Collection
    {
        $owing = Member::query()->owing()->search($this->search)
            ->with('currentSubscription.plan')
            ->get()
            ->sortByDesc(fn (Member $m) => (float) $m->currentSubscription?->balance)
            ->take(self::LIMIT);

        if ($this->owingOnly || $owing->count() >= self::LIMIT) {
            return $owing->values();
        }

        $others = Member::query()->search($this->search)
            ->whereKeyNot($owing->modelKeys())
            ->with('currentSubscription.plan')
            ->orderBy('full_name')
            ->limit(self::LIMIT - $owing->count())
            ->get();

        return $owing->concat($others)->values();
    }

    /** How many members the search matches in all, beyond the LIMIT shown. */
    #[Computed]
    public function matchCount(): int
    {
        return Member::query()
            ->search($this->search)
            ->when($this->owingOnly, fn ($q) => $q->owing())
            ->count();
    }

    /** The full list behind the box: the Members list, same search (and Owing). */
    public function membersListUrl(): string
    {
        return route('members.index', array_filter([
            'status' => $this->owingOnly ? 'owing' : null,
            'search' => $this->search !== '' ? $this->search : null,
        ]));
    }

    #[Computed]
    public function owingTotal(): array
    {
        $owing = Subscription::query()
            ->where('status', MembershipStatus::Active)
            ->where('balance', '>', 0)
            ->whereHas('member');

        return ['amount' => (string) (clone $owing)->sum('balance'), 'members' => (clone $owing)->distinct()->count('member_id')];
    }

    public function record(PaymentService $payments): void
    {
        Gate::authorize('create', Payment::class);

        $member = $this->member;
        $sub = $member?->currentSubscription;

        if ($this->state !== 'pay' || ! $sub) {
            $this->addError('amount', __('A payment can’t be recorded for this member right now.'));

            return;
        }

        // "Pay in full" always takes the balance as it is now, not as it
        // was when the box opened.
        if ($this->mode === 'full') {
            $this->amount = number_format((float) $sub->balance, 2, '.', '');
        }

        $this->validate(['amount' => MoneyRules::positive()], attributes: ['amount' => __('amount')]);

        try {
            $payment = $payments->record($sub, (string) $this->amount, auth()->user());
        } catch (PaymentExceedsBalanceException) {
            $this->addError('amount', __('That’s more than the :amount they owe.', ['amount' => $this->money($sub->balance)]));

            return;
        } catch (SubscriptionNotActiveException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        }

        $fresh = $sub->fresh();

        $this->done = [
            'amount' => $this->money($payment->amount),
            'name' => $member->full_name,
            'balance' => bccomp((string) $fresh->balance, '0', 2) > 0 ? $this->money($fresh->balance) : '',
        ];
        $this->amount = '';
        unset($this->member, $this->state, $this->candidates, $this->owingTotal);

        $this->dispatch('payment-recorded');
    }

    /** From the expired notice: hand over to the Renew box. */
    public function renewInstead(): void
    {
        $member = $this->member;

        if (! $member || $member->trashed()) {
            return;
        }

        Gate::authorize('renew', $member);

        $this->dispatch('close-modal', 'record-payment');
        $this->dispatch('renew-member', memberId: $member->id);
    }

    public function money(string|float|null $value): string
    {
        return ApplicationSetting::current()->currency.' '.number_format((float) $value, 2);
    }

    public function render(): View
    {
        return view('livewire.record-payment-modal');
    }
}
