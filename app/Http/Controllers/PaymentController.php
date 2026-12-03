<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentExceedsBalanceException;
use App\Exceptions\SubscriptionNotActiveException;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Financial reports/history — Admin-only (§3.2 restricts "Access
     * financial reports"; the Receptionist sidebar has no Payments tab, §6).
     */
    public function index(): View
    {
        $this->authorize('viewAny', Payment::class);

        // The period chips: key => first day it covers (null = all time).
        $today = now()->startOfDay();
        $periods = ['all' => null, 'today' => $today, 'month' => $today->copy()->startOfMonth(), '30d' => $today->copy()->subDays(29)];
        $period = array_key_exists((string) Request::query('period'), $periods) ? (string) Request::query('period') : 'all';

        $search = fn () => Payment::query()->search(Request::query('search'));
        $counts = collect($periods)->map(fn ($from) => $search()
            ->when($from, fn ($q) => $q->where('payment_date', '>=', $from->toDateString()))
            ->count())->all();

        $payments = $search()
            ->when($periods[$period], fn ($q, $from) => $q->where('payment_date', '>=', $from->toDateString()))
            ->with([
                'member' => fn ($query) => $query->withTrashed(),
                'receivedBy' => fn ($query) => $query->withTrashed(),
            ])
            ->latest('payment_date')
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('payments', 'counts', 'period'));
    }

    /**
     * Records an additional ("top-up") payment against an existing
     * subscription — both roles can do this (§3.2 — "Record payments").
     */
    public function store(StorePaymentRequest $request, PaymentService $payments): RedirectResponse
    {
        $subscription = Subscription::findOrFail($request->validated('subscription_id'));

        try {
            $payments->record(
                $subscription,
                (string) $request->validated('amount'),
                Auth::user(),
                Request::date('payment_date'),
            );
        } catch (PaymentExceedsBalanceException|SubscriptionNotActiveException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return redirect()->route('members.show', $subscription->member_id)->with('status', 'Payment recorded successfully.');
    }
}
