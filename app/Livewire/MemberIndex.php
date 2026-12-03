<?php

namespace App\Livewire;

use App\Enums\MembershipStatus;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class MemberIndex extends Component
{
    use WithPagination;

    #[Url(as: 'search')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $status = 'all';

    public function mount(): void
    {
        Gate::authorize('viewAny', Member::class);

        // $status comes straight from the URL (#[Url]) on page load, which
        // never passes through updatingStatus() — so the "archived" filter
        // has to be checked here too, or ?status=archived showed archived
        // members to a Receptionist.
        $this->status = $this->allowedStatus($this->status);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        if ($this->status === 'archived') {
            Gate::authorize('viewArchived', Member::class);
        }

        $this->resetPage();
    }

    #[On('member-saved')]
    #[On('member-renewed')]
    #[On('payment-recorded')]
    public function refreshList(): void
    {
        // Re-render happens automatically on next request; this listener's
        // only job is to exist so the dispatched event has a handler.
    }

    /**
     * The member whose "Archive?" confirmation is open, if any. Locked: only
     * askArchive() sets it, after the policy check, so the confirm button
     * can never be pointed at another member from the browser.
     */
    #[Locked]
    public ?int $archivingId = null;

    public function askArchive(int $memberId): void
    {
        Gate::authorize('delete', Member::findOrFail($memberId));
        $this->archivingId = $memberId;
    }

    public function cancelArchive(): void
    {
        $this->archivingId = null;
    }

    public function confirmArchive(): void
    {
        if ($this->archivingId !== null) {
            $this->archive($this->archivingId);
        }

        $this->archivingId = null;
    }

    #[Computed]
    public function archiving(): ?Member
    {
        return $this->archivingId ? Member::find($this->archivingId) : null;
    }

    public function archive(int $memberId): void
    {
        $member = Member::findOrFail($memberId);
        Gate::authorize('delete', $member);
        $member->delete();
    }

    public function setStatus(string $status): void
    {
        $this->status = $this->allowedStatus($status);
        $this->resetPage();
    }

    /**
     * How many members each filter chip would show, for the current search.
     * "Owing" is the same rule as the dashboard's Outstanding card;
     * "archived" only for those allowed to see archived members.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        $base = fn () => Member::query()->search($this->search);

        $counts = [
            'all' => $base()->count(),
            'active' => $base()->active()->count(),
            'expired' => $base()->expired()->count(),
            'owing' => $base()->owing()->count(),
        ];

        if (Gate::allows('viewArchived', Member::class)) {
            $counts['archived'] = $base()->archived()->count();
        }

        return $counts;
    }

    /** The CSV export for exactly what the list shows now. */
    public function exportUrl(): string
    {
        return route('members.export', array_filter([
            'search' => $this->search,
            'status' => $this->allowedStatus($this->status) === 'all' ? null : $this->allowedStatus($this->status),
        ]));
    }

    public function restore(int $memberId): void
    {
        $member = Member::withTrashed()->findOrFail($memberId);
        Gate::authorize('restore', $member);
        $member->restore();
    }

    /**
     * The status filter actually applied: an unknown value, or "archived"
     * without MemberPolicy::viewArchived, falls back to "all".
     */
    private function allowedStatus(string $status): string
    {
        if (! in_array($status, ['all', 'active', 'expired', 'owing', 'archived'], true)) {
            return 'all';
        }

        if ($status === 'archived' && ! Gate::allows('viewArchived', Member::class)) {
            return 'all';
        }

        return $status;
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->setStatus('all');
    }

    /**
     * Computed (cached for the request): the table, the phone cards and the
     * export dialog's count all read it in one render.
     */
    #[Computed]
    public function members(): LengthAwarePaginator
    {
        // Re-checked where the query is built, so no path that sets $status
        // (URL, Livewire update, anything added later) can skip it.
        $status = $this->allowedStatus($this->status);

        return Member::query()
            ->with('currentSubscription.plan')
            ->search($this->search)
            ->when($status === 'active', fn ($q) => $q->active())
            ->when($status === 'expired', fn ($q) => $q->expired())
            ->when($status === 'owing', fn ($q) => $q->owing())
            ->when($status === 'archived', fn ($q) => $q->archived())
            ->orderByRaw(' CASE WHEN members.status = ? THEN 0 WHEN members.status = ? THEN 1 ELSE 2 END ',
                [MembershipStatus::Active->value,
                    MembershipStatus::Expired->value, ])
            ->latest()
            ->paginate(15);
    }

    public function render(): View
    {
        return view('livewire.member-index');
    }
}
