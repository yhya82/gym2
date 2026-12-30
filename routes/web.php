<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// The real /login route is Volt::route('login', 'pages.auth.login') in
// routes/auth.php — a Volt single-file component needs that registration to
// compile/mount correctly; Route::view() can't render it and would also
// shadow the named "login" route other parts of the app depend on.
Route::redirect('/', '/login');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'password.compliant'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth', 'password.compliant'])
    ->name('profile');

// The Livewire/Volt auth stack has no plain logout route of its own (Breeze's
// Volt login/register pages handle auth via component actions) — this is a
// simple, non-reactive action with nothing to gain from being a Livewire
// component, so a plain route is the more direct fit.
Route::post('logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

// password.compliant: see EnsurePasswordIsCompliant — a user whose password
// fails the current policy is held on the change-password screen.
Route::middleware(['auth', 'verified', 'password.compliant'])->group(function () {
    // Registered before the members resource below: that resource's
    // GET /members/{member} would otherwise swallow this as an attempted
    // member-ID lookup, since Laravel matches routes in registration order.
    Route::get('members/export', [MemberController::class, 'export'])
        ->middleware('role:admin')
        ->name('members.export');

    // Shared: both Admin and Receptionist manage members, renewals, and
    // record payments (§3.1/§3.2 — both roles can create/edit/renew members
    // and record payments; only archiving/restoring/viewing the Archived
    // filter is Admin-only, gated per-action via MemberPolicy).
    // withTrashed(['show']): an archived member's page still opens (for
    // anyone allowed to see archived members — checked in the controller),
    // since archiving is meant to preserve their history (§11).
 
    Route::resource('members', MemberController::class)->except(['edit'])->withTrashed(['show']);
 
    Route::post('members/{member}/restore', [MemberController::class, 'restore'])->name('members.restore');
 
    Route::post('members/{member}/renew', [SubscriptionController::class, 'renew'])->name('members.renew');
 
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');

 
    // Everyone's own notifications (NotificationsPage only ever reads the
 
    // signed-in user's), so no role restriction.
    Route::view('notifications', 'notifications.index')->name('notifications.index');

    // Admin-only: plan management, financial reports, user management, and
    // settings are all restricted at the routing layer (§3.2 Restricted
    // Actions), not just hidden in the UI.
    Route::middleware('role:admin')->group(function () {
        Route::resource('plans', PlanController::class)->except(['create', 'edit', 'show']);
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::resource('expenses', ExpenseController::class)->except(['create', 'edit', 'show']);
        Route::resource('expense-categories', ExpenseCategoryController::class)->except(['index', 'create', 'edit', 'show']);
        Route::resource('users', UserController::class)->except(['create', 'edit']);
        Route::get('settings', [SettingController::class, 'show'])->name('settings.show');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::view('settings/security', 'settings.security')->name('settings.security');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    });
});

require __DIR__.'/auth.php';
