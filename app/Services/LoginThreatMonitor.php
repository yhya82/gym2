<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Events\UserNotified;
use App\Models\ApplicationSetting;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Every failed or refused sign-in goes through here, so the three records
 * of it can't drift apart:
 *
 * 1. login_attempts — one row per attempt (the counts and the Security
 *    Center's Failed logins tab).
 * 2. the audit log — real and unknown emails alike. To stay readable under
 *    attack, each email + IP gets one entry per attempt up to the lockout
 *    limit, then a summary every SUMMARY_EVERY attempts.
 * 3. threat alerts — an in-app notification to every Admin when a pattern
 *    below shows up, at most once per ALERT_COOLDOWN_MINUTES per threat.
 *
 * Threats:
 * - guessing: GUESSING_FAILURES+ failures for one email within an hour;
 * - spraying: one IP failing against SPRAY_EMAILS+ different emails within an hour;
 * - locked: attempts continuing against an account that is locked;
 * - ip-blocked: an IP hit LoginForm::IP_MAX_FAILURES.
 */
class LoginThreatMonitor
{
    /** Audit grouping window for one email + IP. */
    public const WINDOW_MINUTES = 15;

    public const SUMMARY_EVERY = 10;

    public const GUESSING_FAILURES = 10;

    public const SPRAY_EMAILS = 5;

    public const ALERT_COOLDOWN_MINUTES = 60;

    public function __construct(private readonly AuditLogger $audit) {}

    public function failed(string $email, ?User $user, ?string $ip, bool $blocked = false): void
    {
        LoginAttempt::create([
            'user_id' => $user?->id,
            'email' => $email,
            'ip_address' => $ip,
            'successful' => false,
            'blocked' => $blocked,
        ]);

        $this->auditAttempt($email, $user, $ip, $blocked);
        $this->detect($email, $user, $ip, $blocked);
    }

    /** One IP reached the per-IP ceiling (once per throttle window). */
    public function ipBlocked(?string $ip, int $failures, int $minutes): void
    {
        $ip ??= 'unknown';

        $this->audit->system('ip-blocked', 'security', "Blocked sign-ins from IP {$ip} for {$minutes} minutes after {$failures} failed attempts across all accounts.", fromRequest: true);
        $this->alert("ip-blocked|{$ip}", __('IP :ip was blocked after :count failed sign-ins across several accounts.', ['ip' => $ip, 'count' => $failures]));
    }

    // ---------------------------------------------------------------- audit

    private function auditAttempt(string $email, ?User $user, ?string $ip, bool $blocked): void
    {
        $from = $ip ?? 'an unknown address';
        $recent = LoginAttempt::query()
            ->where('successful', false)
            ->where('email', $email)
            ->where('ip_address', $ip)
            ->where('created_at', '>=', now()->subMinutes(self::WINDOW_MINUTES))
            ->count();
        $limit = ApplicationSetting::securityPolicy()['lockout_attempts'];

        if ($recent > $limit && $recent % self::SUMMARY_EVERY !== 0) {
            return;
        }

        $who = $user ? $email : "unknown email \"{$email}\"";

        [$action, $description] = match (true) {
            $recent > $limit => ['failed-login', "{$recent} failed attempts for {$who} from {$from} in the last ".self::WINDOW_MINUTES.' minutes.'],
            $blocked && $user?->locked_until?->isFuture() => ['blocked-login', "Sign-in refused for {$who} from {$from}: the account is locked."],
            $blocked => ['blocked-login', "Sign-in refused for {$who} from {$from}: too many attempts."],
            default => ['failed-login', "Failed login attempt for {$who} from {$from}."],
        };

        $user
            ? $this->audit->log($action, 'auth', $description, $user->id, subject: $user)
            : $this->audit->system($action, 'auth', $description, fromRequest: true);
    }

    // -------------------------------------------------------------- detect

    private function detect(string $email, ?User $user, ?string $ip, bool $blocked): void
    {
        $hour = now()->subHour();

        $forEmail = LoginAttempt::where('successful', false)->where('email', $email)->where('created_at', '>=', $hour)->count();

        if ($forEmail >= self::GUESSING_FAILURES) {
            $this->alert("guessing|".mb_strtolower($email), __(':count failed sign-ins for :email in the last hour:known.', [
                'count' => $forEmail,
                'email' => $email,
                'known' => $user ? '' : ' '.__('(no account has this email)'),
            ]));
        }

        if ($ip !== null) {
            $emails = LoginAttempt::where('successful', false)->where('ip_address', $ip)->where('created_at', '>=', $hour)->distinct()->count('email');

            if ($emails >= self::SPRAY_EMAILS) {
                $this->alert("spraying|{$ip}", __('IP :ip tried :count different emails in the last hour.', ['ip' => $ip, 'count' => $emails]));
            }
        }

        if ($blocked && $user?->locked_until?->isFuture()) {
            $this->alert("locked|{$user->id}", __('Someone is still trying to sign in to :name’s locked account (:email) from :ip.', [
                'name' => $user->name,
                'email' => $user->email,
                'ip' => $ip ?? __('an unknown address'),
            ]));
        }
    }

    /** Notifies every Admin, once per key per cooldown. */
    private function alert(string $key, string $message): void
    {
        if (! Cache::add('login-threat|'.$key, true, now()->addMinutes(self::ALERT_COOLDOWN_MINUTES))) {
            return;
        }

        $this->audit->system('threat-detected', 'security', $message, fromRequest: true);

        foreach (User::where('role', UserRole::Admin)->get() as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => NotificationType::SecurityAlert,
                'message' => $message,
                'read_status' => false,
            ]);

            UserNotified::dispatch($admin->id, NotificationType::SecurityAlert, $message);
        }
    }

    // ---------------------------------------------------------- read side

    /**
     * Failed sign-ins since $since, one row per email: attempts, refused
     * while blocked, IPs, last attempt, and the account behind it (if any).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function failuresByEmail(Carbon $since, int $limit = 200): Collection
    {
        $rows = LoginAttempt::query()
            ->where('successful', false)
            ->where('created_at', '>=', $since)
            // Not "as blocked": the model's boolean cast would turn the sum into true/false.
            ->selectRaw('LOWER(email) as email_key, MIN(email) as email, COUNT(*) as attempts, SUM(blocked) as blocked_count, MAX(created_at) as last_at')
            ->groupBy('email_key')
            ->orderByDesc('attempts')
            ->orderByDesc('last_at')
            ->limit($limit)
            ->get();

        $ips = LoginAttempt::query()
            ->where('successful', false)
            ->where('created_at', '>=', $since)
            ->whereIn(DB::raw('LOWER(email)'), $rows->pluck('email_key'))
            ->select(DB::raw('LOWER(email) as email_key'), 'ip_address')
            ->distinct()
            ->get()
            ->groupBy('email_key');

        $users = User::withTrashed()
            ->whereIn(DB::raw('LOWER(email)'), $rows->pluck('email_key'))
            ->get()
            ->keyBy(fn (User $u) => mb_strtolower($u->email));

        return $rows->map(fn ($row) => [
            'email' => $row->email,
            'attempts' => (int) $row->attempts,
            'blocked' => (int) $row->blocked_count,
            'ips' => $ips->get($row->email_key, collect())->pluck('ip_address')->filter()->values()->all(),
            'last_at' => Carbon::parse($row->last_at),
            'user' => $users->get($row->email_key),
        ]);
    }

    /**
     * The threats above, as they stand over the last 24 hours, for the
     * Security Center's "Needs attention".
     *
     * @return Collection<int, array{kind: string, title: string, detail: string, last_at: Carbon}>
     */
    public function currentThreats(): Collection
    {
        $since = now()->subDay();
        $threats = collect();

        $guessing = LoginAttempt::query()
            ->where('successful', false)->where('created_at', '>=', $since)
            ->selectRaw('MIN(email) as email, COUNT(*) as attempts, MAX(created_at) as last_at')
            ->groupBy(DB::raw('LOWER(email)'))
            ->havingRaw('COUNT(*) >= ?', [self::GUESSING_FAILURES])
            ->get();

        foreach ($guessing as $row) {
            $threats->push(['kind' => 'guessing', 'title' => __('Password guessing'), 'detail' => __(':count failed sign-ins for :email', ['count' => $row->attempts, 'email' => $row->email]), 'last_at' => Carbon::parse($row->last_at)]);
        }

        $spraying = LoginAttempt::query()
            ->where('successful', false)->where('created_at', '>=', $since)->whereNotNull('ip_address')
            ->selectRaw('ip_address, COUNT(DISTINCT email) as emails, MAX(created_at) as last_at')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(DISTINCT email) >= ?', [self::SPRAY_EMAILS])
            ->get();

        foreach ($spraying as $row) {
            $threats->push(['kind' => 'spraying', 'title' => __('One IP, many emails'), 'detail' => __('IP :ip tried :count different emails', ['ip' => $row->ip_address, 'count' => $row->emails]), 'last_at' => Carbon::parse($row->last_at)]);
        }

        $locked = LoginAttempt::query()
            ->where('blocked', true)->whereNotNull('user_id')->where('created_at', '>=', $since)
            ->selectRaw('user_id, COUNT(*) as attempts, MAX(created_at) as last_at')
            ->groupBy('user_id')
            ->get();
        $lockedUsers = User::withTrashed()->whereKey($locked->pluck('user_id'))->get()->keyBy('id');

        foreach ($locked as $row) {
            if ($user = $lockedUsers->get($row->user_id)) {
                $threats->push(['kind' => 'locked', 'title' => __('Locked account still tried'), 'detail' => __(':count refused sign-ins for :name (:email)', ['count' => $row->attempts, 'name' => $user->name, 'email' => $user->email]), 'last_at' => Carbon::parse($row->last_at)]);
            }
        }

        foreach (AuditLog::where('action', 'ip-blocked')->where('created_at', '>=', $since)->latest('id')->get() as $entry) {
            $threats->push(['kind' => 'ip-blocked', 'title' => __('IP blocked'), 'detail' => $entry->description, 'last_at' => $entry->created_at]);
        }

        return $threats->sortByDesc('last_at')->values();
    }
}
