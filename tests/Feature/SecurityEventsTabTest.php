<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\SecurityCenter;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The Security Center's Security Events tab: threats first, group chips
 * with counts, period, search, columns, and the matching Audit Log link.
 */
class SecurityEventsTabTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Head Admin']);
        $this->staff = User::factory()->create(['role' => UserRole::Receptionist, 'name' => 'Awa Ceesay']);

        $entries = [
            [$this->staff->id, 'login', 'auth', 'Awa Ceesay logged in.', '10.0.0.1'],
            [$this->staff->id, 'failed-login', 'auth', 'Failed login attempt for awa@gym.test from 10.0.0.66.', '10.0.0.66'],
            [null, 'threat-detected', 'security', 'IP 10.0.0.66 tried 5 different emails in the last hour.', '10.0.0.66'],
            [$this->admin->id, 'update-policy', 'security', 'Changed the password policy.', '10.0.0.2'],
            [$this->admin->id, 'create', 'members', 'Created member Lamin.', '10.0.0.2'],
        ];

        foreach ($entries as [$user, $action, $module, $description, $ip]) {
            AuditLog::create(['user_id' => $user, 'action' => $action, 'module' => $module, 'description' => $description, 'ip_address' => $ip]);
        }
    }

    private function tab()
    {
        return Livewire::actingAs($this->admin)->test(SecurityCenter::class)->call('selectTab', 'events');
    }

    public function test_threats_and_refusals_are_shown_first_with_counts_per_group(): void
    {
        $tab = $this->tab()
            ->assertSee(['Failed login attempt for awa@gym.test', 'IP 10.0.0.66 tried 5 different emails', '10.0.0.66', 'Awa Ceesay', 'System'])
            ->assertDontSee('Awa Ceesay logged in.')
            ->assertDontSee('Changed the password policy.')
            ->assertDontSee('Created member Lamin.');

        $this->assertSame(['threats' => 2, 'signins' => 1, 'admin' => 1, 'all' => 4], $tab->instance()->eventCounts);
    }

    public function test_the_chips_switch_between_groups(): void
    {
        $this->tab()
            ->call('setEventGroup', 'signins')
            ->assertSee('Awa Ceesay logged in.')
            ->assertDontSee('Failed login attempt')
            ->call('setEventGroup', 'admin')
            ->assertSee('Changed the password policy.')
            ->call('setEventGroup', 'all')
            ->assertSee(['Awa Ceesay logged in.', 'Failed login attempt', 'Changed the password policy.'])
            ->assertDontSee('Created member Lamin.');
    }

    public function test_search_finds_an_ip_or_a_name_and_the_period_limits_by_time(): void
    {
        AuditLog::insert(['user_id' => $this->staff->id, 'action' => 'failed-login', 'module' => 'auth', 'description' => 'Old failure.', 'ip_address' => '10.9.9.9', 'created_at' => now()->subDays(10)]);

        $this->tab()
            ->set('eventSearch', '10.0.0.66')
            ->assertSee('IP 10.0.0.66 tried 5 different emails')
            ->set('eventSearch', '')
            ->assertDontSee('Old failure.')
            ->call('setEventPeriod', 'all')
            ->assertSee('Old failure.');
    }

    public function test_open_in_audit_log_carries_the_same_filters(): void
    {
        $url = $this->tab()->call('setEventGroup', 'signins')->set('eventSearch', 'awa')->instance()->auditLogUrl();

        $this->assertStringContainsString('events=signins', $url);
        $this->assertStringContainsString('range=7d', $url);
        $this->assertStringContainsString('search=awa', $url);

        $this->actingAs($this->admin)->get($url)
            ->assertOk()
            ->assertSee('Showing security events:')
            ->assertSee('Awa Ceesay logged in.')
            ->assertDontSee('Changed the password policy.');
    }
}
