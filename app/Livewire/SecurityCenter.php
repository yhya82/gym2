<?php

namespace App\Livewire;

use App\Models\ApplicationSetting;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginThreatMonitor;
use App\Services\SecurityScore;
use App\Support\AuditActions;
use App\Support\DeviceName;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityCenter extends Component
{
    use WithPagination;

    private const TABS = ['overview', 'failed', 'policy', 'locked', 'sessions', 'events'];

    /** Failed logins tab periods: key => hours back. */
    public const FAILED_PERIODS = ['24h' => 24, '7d' => 168, '30d' => 720];

    #[Url(as: 'period')]
    public string $failedPeriod = '24h';

    /** Security Events tab periods: key => hours back (null = all time). */
    public const EVENT_PERIODS = ['24h' => 24, '7d' => 168, '30d' => 720, 'all' => null];

    #[Url(as: 'events')]
    public string $eventGroup = 'threats';

    #[Url(as: 'since')]
    public string $eventPeriod = '7d';

    #[Url(as: 'q', except: '')]
    public string $eventSearch = '';

    /** A session counts as "online" if it was active this recently. */
    private const ONLINE_MINUTES = 5;

    #[Url(as: 'tab')]
    public string $tab = 'overview';

    public bool $editing = false;

    // Password policy form — named after their application_settings columns.
    public int|string $password_min_length = 8;

    public bool $password_require_uppercase = false;

    public bool $password_require_lowercase = false;

    public bool $password_require_number = false;

    public bool $password_require_symbol = false;

    public int|string $lockout_attempts = 5;

    public int|string $lockout_minutes = 10;

    public int|string $password_history = 0;

    public int|string $session_timeout_minutes = 120;

    public function mount(): void
    {
        $this->authorizeAdmin();

        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'overview';
        }

        if (! array_key_exists($this->failedPeriod, self::FAILED_PERIODS)) {
            $this->failedPeriod = '24h';
        }

        if (! array_key_exists($this->eventGroup, AuditActions::SECURITY_GROUPS)) {
            $this->eventGroup = 'threats';
        }

        if (! array_key_exists($this->eventPeriod, self::EVENT_PERIODS)) {
            $this->eventPeriod = '7d';
        }

        $this->fillPolicyForm();
    }

    public function selectTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'overview';
    }

    public function setFailedPeriod(string $period): void
    {
        $this->failedPeriod = array_key_exists($period, self::FAILED_PERIODS) ? $period : '24h';
        unset($this->failedLogins);
    }

    // --------------------------------------------------------- failed logins

    #[Computed]
    public function failedLogins(): Collection
    {
        return app(LoginThreatMonitor::class)->failuresByEmail($this->failedSince());
    }

    #[Computed]
    public function threats(): Collection
    {
        return app(LoginThreatMonitor::class)->currentThreats();
    }

    /** The Failed logins table as a CSV, for the selected period. */
    public function exportFailedLogins(): StreamedResponse
    {
        $this->authorizeAdmin();

        $rows = app(LoginThreatMonitor::class)->failuresByEmail($this->failedSince(), limit: 10000);
        $period = $this->failedPeriod;

        app(AuditLogger::class)->log('export', 'security', "Exported failed logins ({$period}, {$rows->count()} emails).");

        // A leading = + - @ would make a spreadsheet run the cell as a formula.
        $safe = fn (?string $v) => $v !== null && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Email', 'Account', 'Failed attempts', 'Refused while blocked', 'IP addresses', 'Last attempt (UTC)', 'Locked now']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $safe($row['email']),
                    $row['user'] ? $safe($row['user']->name) : 'No account',
                    $row['attempts'],
                    $row['blocked'],
                    implode(' ', $row['ips']),
                    $row['last_at']->utc()->format('Y-m-d H:i:s'),
                    $row['user']?->locked_until?->isFuture() ? 'Yes' : 'No',
                ]);
            }

            fclose($out);
        }, "failed-logins-{$period}-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function failedSince(): Carbon
    {
        return now()->subHours(self::FAILED_PERIODS[$this->failedPeriod] ?? 24);
    }

    // --------------------------------------------------------- security events

    public function setEventGroup(string $group): void
    {
        $this->eventGroup = array_key_exists($group, AuditActions::SECURITY_GROUPS) ? $group : 'threats';
        $this->resetPage('eventsPage');
    }

    public function setEventPeriod(string $period): void
    {
        $this->eventPeriod = array_key_exists($period, self::EVENT_PERIODS) ? $period : '7d';
        $this->resetPage('eventsPage');
    }

    public function updatedEventSearch(): void
    {
        $this->eventSearch = mb_substr(trim($this->eventSearch), 0, 100);
        $this->resetPage('eventsPage');
    }

    /** Events for the current period + search, before the group chip. */
    private function eventQuery(string $group): Builder
    {
        $hours = self::EVENT_PERIODS[$this->eventPeriod] ?? null;

        return AuditLog::query()
            ->securityEvents($group)
            ->when($hours, fn (Builder $q) => $q->where('created_at', '>=', now()->subHours($hours)))
            ->search($this->eventSearch ?: null);
    }

    /** @return array<string, int> group => count, for the chips */
    #[Computed]
    public function eventCounts(): array
    {
        return collect(array_keys(AuditActions::SECURITY_GROUPS))
            ->mapWithKeys(fn (string $group) => [$group => $this->eventQuery($group)->count()])
            ->all();
    }

    /**
     * The same view in the Audit Log. Its quick ranges are calendar days,
     * so "last 24 hours" opens as "from yesterday".
     */
    public function auditLogUrl(): string
    {
        $tz = ApplicationSetting::current()->timezone;
        $tz = in_array($tz, timezone_identifiers_list(), true) ? $tz : config('app.timezone');

        return route('audit-logs.index', array_filter([
            'events' => $this->eventGroup,
            'range' => match ($this->eventPeriod) { '7d' => '7d', '30d' => '30d', default => null },
            'from' => $this->eventPeriod === '24h' ? now($tz)->subDay()->toDateString() : null,
            'search' => $this->eventSearch ?: null,
        ]));
    }

    // ---------------------------------------------------------------- policy

    public function startEditing(): void
    {
        $this->authorizeAdmin();
        $this->resetErrorBag();
        $this->fillPolicyForm();
        $this->editing = true;
    }

    public function cancelEditing(): void
    {
        $this->resetErrorBag();
        $this->fillPolicyForm();
        $this->editing = false;
    }

    /**
     * From an Overview recommendation's "Fix" button: opens the policy
     * already in edit mode.
     */
    public function fixPolicy(): void
    {
        $this->tab = 'policy';
        $this->startEditing();
    }

    public function resetToDefaults(): void
    {
        $this->authorizeAdmin();

        foreach (ApplicationSetting::SECURITY_DEFAULTS as $key => $value) {
            $this->{$key} = $value;
        }
    }

    public function savePolicy(): void
    {
        $settings = $this->authorizeAdmin();

        // Same bounds as the CHECK constraints on application_settings.
        $validated = $this->validate([
            'password_min_length' => ['required', 'integer', 'between:6,64'],
            'password_require_uppercase' => ['boolean'],
            'password_require_lowercase' => ['boolean'],
            'password_require_number' => ['boolean'],
            'password_require_symbol' => ['boolean'],
            'lockout_attempts' => ['required', 'integer', 'between:1,20'],
            'lockout_minutes' => ['required', 'integer', 'between:1,1440'],
            'password_history' => ['required', 'integer', 'between:0,24'],
            'session_timeout_minutes' => ['required', 'integer', 'between:5,1440'],
        ], attributes: [
            'password_min_length' => 'minimum password length',
            'lockout_attempts' => 'number of attempts to lockout',
            'lockout_minutes' => 'number of minutes to lockout',
            'password_history' => 'password history',
            'session_timeout_minutes' => 'session timeout',
        ]);

        // ApplicationSettingObserver writes the audit entry.
        $settings->update($validated);

        $this->fillPolicyForm();
        $this->editing = false;
        $this->dispatch('security-policy-saved');
    }

    // ---------------------------------------------------- accounts & sessions

    public function unlock(int $userId): void
    {
        $this->authorizeAdmin();

        $user = User::findOrFail($userId);

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        app(AuditLogger::class)->log('account-unlocked', 'security', "Unlocked {$user->name}'s account.", subject: $user);
    }

    /**
     * $key is a SHA-256 of the session id, never the id itself: a raw
     * session id is a login token, so it must never be sent to a browser,
     * even an Admin's.
     */
    public function revokeSession(string $key): void
    {
        $this->authorizeAdmin();

        $row = $this->activeSessionRows()->first(fn ($s) => hash('sha256', $s->id) === $key);

        if (! $row) {
            return;
        }

        if ($row->id === session()->getId()) {
            $this->addError('sessions', __('You cannot revoke your own current session. Log out instead.'));

            return;
        }

        $user = User::find($row->user_id);

        DB::table($this->sessionTable())->where('id', $row->id)->delete();

        app(AuditLogger::class)->log(
            'session-revoked',
            'security',
            "Revoked a session for {$user?->name} (".DeviceName::from($row->user_agent).", {$row->ip_address}).",
            subject: $user,
        );
    }

    /**
     * Ends every session the user has (except the Admin's own current one)
     * and rotates their "remember me" token, so a remembered browser can't
     * quietly log them back in.
     */
    public function signOutEverywhere(int $userId): void
    {
        $this->authorizeAdmin();

        $user = User::findOrFail($userId);

        if ($this->usesDatabaseSessions()) {
            DB::table($this->sessionTable())
                ->where('user_id', $user->id)
                ->where('id', '!=', session()->getId())
                ->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();

        app(AuditLogger::class)->log('sessions-revoked', 'security', "Signed {$user->name} out of all sessions.", subject: $user);
    }

    // ------------------------------------------------------------- read side

    #[Computed]
    public function policy(): array
    {
        return ApplicationSetting::securityPolicy();
    }

    #[Computed]
    public function score(): array
    {
        return app(SecurityScore::class)->evaluate($this->policy);
    }

    #[Computed]
    public function stats(): array
    {
        $sessions = $this->activeSessionRows();
        $onlineSince = now()->subMinutes(self::ONLINE_MINUTES)->getTimestamp();

        return [
            'total_logins' => LoginAttempt::count(),
            'successful_logins' => LoginAttempt::where('successful', true)->count(),
            'failed_logins' => LoginAttempt::where('successful', false)->count(),
            'locked_accounts' => User::where('locked_until', '>', now())->count(),
            'active_sessions' => $sessions->count(),
            'online_users' => $sessions->where('last_activity', '>=', $onlineSince)->pluck('user_id')->unique()->count(),
        ];
    }

    #[Computed]
    public function lockedUsers(): Collection
    {
        return User::where('locked_until', '>', now())->orderBy('locked_until')->get();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function sessions(): Collection
    {
        $rows = $this->activeSessionRows();
        $users = User::whereKey($rows->pluck('user_id')->unique())->get()->keyBy('id');
        $onlineSince = now()->subMinutes(self::ONLINE_MINUTES)->getTimestamp();
        $currentId = session()->getId();

        return $rows
            ->filter(fn ($row) => $users->has($row->user_id))
            ->map(fn ($row) => [
                'key' => hash('sha256', $row->id),
                'user' => $users[$row->user_id],
                'device' => DeviceName::from($row->user_agent),
                'ip_address' => $row->ip_address,
                'last_active' => Carbon::createFromTimestamp($row->last_activity),
                'online' => $row->last_activity >= $onlineSince,
                'current' => $row->id === $currentId,
            ])
            ->values();
    }

    #[Computed]
    public function recentEvents(): Collection
    {
        return AuditLog::query()
            ->with('user')
            ->securityEvents()
            ->latest('id')
            ->limit(5)
            ->get();
    }

    public function usesDatabaseSessions(): bool
    {
        return config('session.driver') === 'database';
    }

    /**
     * Badge label + colour classes for an audit-log action.
     *
     * @return array{0: string, 1: string}
     */
    public function eventBadge(string $action): array
    {
        return [AuditActions::label($action), AuditActions::badgeClasses($action)];
    }

    public function render(): View
    {
        $events = $this->tab === 'events'
            ? $this->eventQuery($this->eventGroup)
                ->with(['user', 'subject'])
                ->latest('id')
                ->paginate(20, pageName: 'eventsPage')
            : null;

        return view('livewire.security-center', compact('events'));
    }

    // --------------------------------------------------------------- helpers

    private function authorizeAdmin(): ApplicationSetting
    {
        $settings = ApplicationSetting::current();
        Gate::authorize('update', $settings);

        return $settings;
    }

    private function fillPolicyForm(): void
    {
        foreach (ApplicationSetting::securityPolicy() as $key => $value) {
            $this->{$key} = $value;
        }
    }

    private function sessionTable(): string
    {
        return config('session.table', 'sessions');
    }

    /**
     * Signed-in sessions that haven't hit the session timeout yet. Sessions
     * only live in a table with the database driver; with any other driver
     * there's nothing to list (the view says so).
     */
    private function activeSessionRows(): Collection
    {
        if (! $this->usesDatabaseSessions()) {
            return collect();
        }

        $since = now()->subMinutes(ApplicationSetting::securityPolicy()['session_timeout_minutes'])->getTimestamp();

        return DB::table($this->sessionTable())
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $since)
            ->orderByDesc('last_activity')
            ->get(['id', 'user_id', 'ip_address', 'user_agent', 'last_activity']);
    }
}
