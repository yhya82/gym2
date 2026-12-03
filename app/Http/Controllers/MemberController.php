<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidPhoneNumberException;
use App\Exceptions\PaymentExceedsBalanceException;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use App\Models\Plan;
use App\Services\AuditLogger;
use App\Services\MemberRegistrationService;
use App\Services\PhoneNumberService;
use App\Support\CsvCell;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request as RequestFacade;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberController extends Controller
{
    /**
     * Data fetching/filtering now lives in the MemberIndex Livewire
     * component (search/pagination need to be reactive, not full-page
     * reloads) — this just gates the route and renders the page.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Member::class);

        return view('members.index');
    }

    public function create(): View
    {
        $this->authorize('create', Member::class);

        return view('members.create');
    }

    /**
     * Mirrors MemberIndex's own search/status filtering exactly, minus
     * pagination — the export always covers every row matching the current
     * filter, not just the page currently on screen.
     */
    public function export(AuditLogger $audit): StreamedResponse
    {
        $this->authorize('export', Member::class);

        $search = RequestFacade::query('search');
        $status = RequestFacade::query('status', 'all');

        $members = Member::query()
            ->with('currentSubscription.plan')
            ->search($search)
            ->when($status === 'active', fn ($q) => $q->active())
            ->when($status === 'expired', fn ($q) => $q->expired())
            ->when($status === 'owing', fn ($q) => $q->owing())
            ->when($status === 'archived', fn ($q) => $q->archived())
            ->latest()
            ->get();

        // One file holds every matching member's name and phone number, so
        // who took it, and how much, belongs in the audit trail.
        $audit->log('export', 'members', sprintf(
            'Exported %d member(s) to CSV (filter: %s%s).',
            $members->count(),
            $status,
            $search ? ", search \"{$search}\"" : '',
        ));

        $filename = 'members-'.now()->toDateString().'.csv';

        return new StreamedResponse(function () use ($members) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Name', 'Phone', 'Plan', 'Plan Price', 'Amount Paid', 'Status', 'Start Date', 'Expiry Date']);

            foreach ($members as $member) {
                $subscription = $member->currentSubscription;

                fputcsv($handle, [
                    // Typed by staff — see CsvCell for why it's escaped.
                    CsvCell::text($member->full_name),
                    // A leading "+" reads as a formula to Excel/Sheets when
                    // opening a CSV — wrapping it in ="..." forces it to
                    // display as the literal text instead of a warning or a
                    // mangled value. (Safe: the app builds this one itself
                    // from a validated E.164 number.)
                    '="'.$member->phone_number_formatted.'"',
                    CsvCell::text($subscription?->plan?->plan_name ?? ''),
                    $subscription?->plan_price ?? '',
                    $subscription?->amount_paid ?? '',
                    $member->trashed() ? 'Archived' : ucfirst($member->status->value),
                    $subscription?->start_date?->toDateString() ?? '',
                    $subscription?->expiry_date?->toDateString() ?? '',
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function store(StoreMemberRequest $request, MemberRegistrationService $registration): RedirectResponse
    {
        $plan = Plan::findOrFail($request->validated('plan_id'));

        try {
            $member = $registration->register(
                $request->validated('full_name'),
                $request->validated('phone_number'),
                $plan,
                RequestFacade::date('start_date') ?? now(),
                (string) $request->validated('payment_amount'),
                Auth::user(),
            );
        } catch (InvalidPhoneNumberException $e) {
            throw ValidationException::withMessages(['phone_number' => $e->getMessage()]);
        } catch (PaymentExceedsBalanceException $e) {
            throw ValidationException::withMessages(['payment_amount' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            // Canonicalization only happens inside the service, so this can't
            // be pre-validated with a Rule::unique against the raw input —
            // the members_phone_number_unique index is the first point a
            // duplicate (post-canonicalization) can actually be detected.
            throw ValidationException::withMessages(['phone_number' => 'This phone number is already registered to another member.']);
        }

        return redirect()->route('members.show', $member)->with('status', 'Member created successfully.');
    }

    public function show(Member $member): View
    {
        $this->authorize('view', $member);

        // The route resolves archived members too; only those allowed to
        // see archived members (Admins) may open one.
        if ($member->trashed()) {
            $this->authorize('viewArchived', Member::class);
        }

        $member->load(['subscriptions.plan', 'payments.receivedBy', 'createdBy']);

        return view('members.show', compact('member'));
    }

    public function update(UpdateMemberRequest $request, Member $member, PhoneNumberService $phoneNumbers): RedirectResponse
    {
        try {
            $member->update([
                'full_name' => $request->validated('full_name'),
                'phone_number' => $phoneNumbers->canonicalize($request->validated('phone_number')),
            ]);
        } catch (InvalidPhoneNumberException $e) {
            throw ValidationException::withMessages(['phone_number' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['phone_number' => 'This phone number is already registered to another member.']);
        }

        return redirect()->route('members.show', $member)->with('status', 'Member information saved.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        $member->delete();

        return redirect()->route('members.index')->with('status', "{$member->full_name} archived.");
    }

    public function restore(int $member): RedirectResponse
    {
        $member = Member::withTrashed()->findOrFail($member);

        $this->authorize('restore', $member);

        $member->restore();

        return redirect()->route('members.show', $member)->with('status', "{$member->full_name} restored.");
    }
}
