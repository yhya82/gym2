<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Livewire\SecurityCenter;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\Notification;
use App\Models\User;
use App\Services\LoginThreatMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/**
 * Failed and refused sign-ins: what's recorded, the audit grouping, threat
 * alerts to Admins and the Security Center's Failed logins tab.
 */
class LoginThreatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function failLogin(string $email): void
    {
        Volt::test('pages.auth.login')
            ->set('form.email', $email)
            ->set('form.password', 'wrong-password')
            ->call('login');
    }

    public function test_refused_attempts_on_a_locked_account_are_audit_logged_and_alert_admins(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $staff = User::factory()->create(['role' => UserRole::Receptionist, 'email' => 'awa@gym.test', 'locked_until' => now()->addMinutes(10)]);

        $this->failLogin('awa@gym.test');

        $this->assertTrue(LoginAttempt::where('user_id', $staff->id)->where('blocked', true)->exists());
        $this->assertDatabaseHas('audit_logs', ['action' => 'blocked-login', 'user_id' => $staff->id]);

        $alert = Notification::where('user_id', $admin->id)->sole();
        $this->assertSame(NotificationType::SecurityAlert, $alert->type);
        $this->assertStringContainsString('locked account (awa@gym.test)', $alert->message);
    }

    public function test_repeated_failures_are_grouped_in_the_audit_log_and_alerted_once(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // Unknown email: five per-attempt entries (the lockout limit), then
        // throttled — the rest are refusals, summarised every 10.
        for ($i = 0; $i < LoginThreatMonitor::GUESSING_FAILURES + 2; $i++) {
            $this->failLogin('ghost@example.com');
        }

        $this->assertSame(LoginThreatMonitor::GUESSING_FAILURES + 2, LoginAttempt::where('email', 'ghost@example.com')->count());
        $this->assertLessThan(LoginThreatMonitor::GUESSING_FAILURES, AuditLog::whereIn('action', ['failed-login', 'blocked-login'])->count());
        $this->assertSame(1, AuditLog::where('description', 'like', '10 failed attempts for unknown email%')->count());

        $alerts = Notification::where('user_id', $admin->id)->pluck('message');
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('ghost@example.com', $alerts->first());
        $this->assertStringContainsString('no account has this email', $alerts->first());
    }

    public function test_one_ip_trying_many_emails_raises_a_spraying_alert(): void
    {
        User::factory()->create(['role' => UserRole::Admin]);

        foreach (range(1, LoginThreatMonitor::SPRAY_EMAILS) as $n) {
            $this->failLogin("user{$n}@example.com");
        }

        $this->assertTrue(Notification::where('message', 'like', '%tried '.LoginThreatMonitor::SPRAY_EMAILS.' different emails%')->exists());
        $this->assertTrue(AuditLog::where('action', 'threat-detected')->exists());
    }

    public function test_the_failed_logins_tab_lists_each_email_with_counts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $staff = User::factory()->create(['name' => 'Awa Ceesay', 'email' => 'awa@gym.test']);

        LoginAttempt::create(['user_id' => $staff->id, 'email' => 'awa@gym.test', 'ip_address' => '10.0.0.1', 'successful' => false]);
        LoginAttempt::create(['user_id' => $staff->id, 'email' => 'awa@gym.test', 'ip_address' => '10.0.0.2', 'successful' => false, 'blocked' => true]);
        LoginAttempt::create(['user_id' => $staff->id, 'email' => 'awa@gym.test', 'ip_address' => '10.0.0.2', 'successful' => false, 'blocked' => true]);
        LoginAttempt::create(['email' => 'ghost@example.com', 'ip_address' => '10.0.0.9', 'successful' => false]);
        LoginAttempt::create(['email' => 'awa@gym.test', 'ip_address' => '10.0.0.1', 'successful' => true]);

        $rows = app(LoginThreatMonitor::class)->failuresByEmail(now()->subDay())->keyBy('email');
        $this->assertSame(3, $rows['awa@gym.test']['attempts']);
        $this->assertSame(2, $rows['awa@gym.test']['blocked']);
        $this->assertEqualsCanonicalizing(['10.0.0.1', '10.0.0.2'], $rows['awa@gym.test']['ips']);
        $this->assertTrue($rows['awa@gym.test']['user']->is($staff));
        $this->assertNull($rows['ghost@example.com']['user']);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->call('selectTab', 'failed')
            ->assertSee(['Failed logins by email', 'awa@gym.test', 'Awa Ceesay', 'ghost@example.com', 'No account', '10.0.0.2', '2 refused while blocked']);
    }

    public function test_failed_logins_export_as_csv(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        LoginAttempt::create(['email' => '=cmd@example.com', 'ip_address' => '10.0.0.9', 'successful' => false]);

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->call('exportFailedLogins')
            ->assertFileDownloaded('failed-logins-24h-'.now()->format('Y-m-d').'.csv', contentType: 'text/csv');

        $this->assertDatabaseHas('audit_logs', ['action' => 'export', 'module' => 'security']);
    }

    public function test_threats_show_under_needs_attention(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        foreach (range(1, LoginThreatMonitor::GUESSING_FAILURES) as $n) {
            LoginAttempt::create(['email' => 'target@gym.test', 'ip_address' => '10.0.0.7', 'successful' => false]);
        }

        Livewire::actingAs($admin)
            ->test(SecurityCenter::class)
            ->assertSee(['Password guessing', '10 failed sign-ins for target@gym.test', 'See failed logins']);
    }
}
