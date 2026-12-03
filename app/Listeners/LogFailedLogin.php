<?php

namespace App\Listeners;

use App\Services\LoginThreatMonitor;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class LogFailedLogin
{
    // Deliberately not ShouldQueue: needs the current HTTP request's IP.
    public function __construct(
        private readonly LoginThreatMonitor $monitor,
    ) {}

    /**
     * A wrong password, for a real account or an email with no account.
     * The monitor records the attempt, writes the audit entry (both kinds
     * — audit_logs.user_id is nullable now, so unknown emails no longer
     * have to fall back to the server log) and raises threat alerts.
     */
    public function handle(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $ip = Request::ip();

        $this->monitor->failed($email, $event->user, $ip);

        // Still in the server log too, for anyone watching it.
        if (! $event->user) {
            Log::warning("Failed login attempt for unknown email \"{$email}\" from {$ip}.");
        }
    }
}
