<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Livewire\MemberIndex;
use App\Models\Member;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_table_shows_the_current_subscriptions_start_date(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $plan = Plan::factory()->create();
        $member = Member::factory()->create();
        $member->subscriptions()->create([
            'plan_id' => $plan->id,
            'start_date' => '2026-03-05',
            'expiry_date' => now()->addDays(30),
            'plan_price' => $plan->price,
            'amount_paid' => $plan->price,
            'balance' => 0,
            'status' => MembershipStatus::Active,
        ]);

        Livewire::actingAs($admin)
            ->test(MemberIndex::class)
            ->assertSee('Start date')
            ->assertSee('5 Mar 2026');
    }

    private function memberWith(string $name, MembershipStatus $status, string $balance = '0.00', int $expiresInDays = 30): Member
    {
        $plan = Plan::factory()->create(['price' => '500.00']);
        $member = Member::factory()->create(['full_name' => $name, 'status' => $status]);
        $member->subscriptions()->create([
            'plan_id' => $plan->id,
            'start_date' => now()->addDays($expiresInDays - 30),
            'expiry_date' => now()->addDays($expiresInDays),
            'plan_price' => '500.00',
            'amount_paid' => number_format(500 - (float) $balance, 2, '.', ''),
            'balance' => $balance,
            'status' => $status,
        ]);

        return $member;
    }

    public function test_the_chips_count_each_status_for_the_current_search(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->memberWith('Awa Jallow', MembershipStatus::Active, '100.00');
        $this->memberWith('Awa Sowe', MembershipStatus::Expired, '0.00', -4);
        $this->memberWith('Lamin Bah', MembershipStatus::Active);
        $this->memberWith('Old Member', MembershipStatus::Active)->delete();

        $component = Livewire::actingAs($admin)->test(MemberIndex::class);
        $this->assertSame(['all' => 3, 'active' => 2, 'expired' => 1, 'owing' => 1, 'archived' => 1], $component->instance()->counts);

        $component->set('search', 'Awa');
        $this->assertSame(['all' => 2, 'active' => 1, 'expired' => 1, 'owing' => 1, 'archived' => 0], $component->instance()->counts);

        $component->call('setStatus', 'owing')
            ->assertSet('status', 'owing')
            ->assertSee('Awa Jallow')
            ->assertSee('GMD 100.00 owed')
            ->assertDontSee('Lamin Bah');
    }

    public function test_rows_show_what_is_owed_and_when_it_expires(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->memberWith('Owes Omar', MembershipStatus::Active, '250.00', 22);
        $this->memberWith('Lapsed Lamin', MembershipStatus::Expired, '0.00', -34);

        Livewire::actingAs($admin)->test(MemberIndex::class)
            ->assertSee('GMD 250.00 owed')
            ->assertSee('in 22 days')
            ->assertSee('34 days ago');
    }

    public function test_archiving_asks_first_and_only_an_admin_can(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $receptionist = User::factory()->create(['role' => UserRole::Receptionist]);
        $member = $this->memberWith('Binta Camara', MembershipStatus::Active);

        Livewire::actingAs($receptionist)->test(MemberIndex::class)
            ->call('askArchive', $member->id)
            ->assertForbidden();

        $component = Livewire::actingAs($admin)->test(MemberIndex::class)
            ->call('askArchive', $member->id)
            ->assertSet('archivingId', $member->id)
            ->assertSee('Archive Binta Camara?');
        $this->assertFalse($member->fresh()->trashed());

        $component->call('cancelArchive')->assertSet('archivingId', null);
        $this->assertFalse($member->fresh()->trashed());

        $component->call('askArchive', $member->id)->call('confirmArchive')->assertSet('archivingId', null);
        $this->assertTrue($member->fresh()->trashed());
    }

    public function test_the_archive_target_cannot_be_set_from_the_browser(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $member = $this->memberWith('Binta Camara', MembershipStatus::Active);

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($admin)->test(MemberIndex::class)->set('archivingId', $member->id);
    }

    public function test_the_export_link_follows_the_current_filter_and_search(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $component = Livewire::actingAs($admin)->test(MemberIndex::class);
        $this->assertSame(route('members.export'), $component->instance()->exportUrl());

        $component->set('search', 'Awa')->call('setStatus', 'expired');
        $this->assertSame(route('members.export', ['search' => 'Awa', 'status' => 'expired']), $component->instance()->exportUrl());
    }

    public function test_receptionists_get_no_archived_chip_or_export(): void
    {
        $receptionist = User::factory()->create(['role' => UserRole::Receptionist]);

        $component = Livewire::actingAs($receptionist)->test(MemberIndex::class)
            ->assertDontSee('Export CSV')
            ->assertDontSee('Archived');
        $this->assertArrayNotHasKey('archived', $component->instance()->counts);

        $component->call('setStatus', 'archived')->assertSet('status', 'all');
    }
}
