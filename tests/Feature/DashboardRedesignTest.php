<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Livewire\AdminDashboard;
use App\Livewire\MemberIndex;
use App\Livewire\ReceptionistDashboard;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The Amber dashboard: the Members row with Outstanding, the links its
 * buttons lead to, and what each role sees.
 */
class DashboardRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function owingMember(string $name, string $balance = '50.00', MembershipStatus $status = MembershipStatus::Active): Member
    {
        $member = Member::factory()->create(['full_name' => $name]);
        Subscription::factory()->create([
            'member_id' => $member->id,
            'plan_price' => '100.00',
            'amount_paid' => number_format(100 - (float) $balance, 2, '.', ''),
            'balance' => $balance,
            'status' => $status,
        ]);

        return $member;
    }

    public function test_the_owing_filter_lists_exactly_the_members_the_outstanding_card_counts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->owingMember('Owes Omar', '40.00');
        $this->owingMember('Paid Penda', '0.00');
        $this->owingMember('Old Debt Ousman', '30.00', MembershipStatus::Expired); // expired subscription: not counted
        $this->owingMember('Archived Awa', '20.00')->delete();                      // archived: not counted

        $this->assertSame(['amount' => 40.0, 'members' => 1],
            Livewire::actingAs($admin)->test(AdminDashboard::class)->instance()->outstanding);

        Livewire::actingAs($admin)->test(MemberIndex::class)
            ->set('status', 'owing')
            ->assertSee('Owes Omar')
            ->assertDontSee('Paid Penda')
            ->assertDontSee('Old Debt Ousman')
            ->assertDontSee('Archived Awa');
    }

    public function test_the_member_cards_link_to_the_matching_member_lists(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->owingMember('Owes Omar');
        Member::factory()->create(['status' => MembershipStatus::Expired]);

        // Outstanding › Collect opens the payment box (RecordPaymentModalTest);
        // Expired › Renew still opens the filtered list.
        Livewire::actingAs($admin)->test(AdminDashboard::class)
            ->assertSee('1 member owes')
            ->assertSee("\$dispatch('record-payment', { owingOnly: true })", false)
            ->assertSee(route('members.index', ['status' => 'expired']), false)
            ->assertSee(route('expenses.index', ['create' => 1]), false)
            ->assertSee(route('plans.index', ['create' => 1]), false)
            ->assertSee(['Record payment', 'Add member', 'Renew member', 'Add plan']);
    }

    public function test_an_empty_gym_shows_no_percentages(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        Livewire::actingAs($admin)->test(AdminDashboard::class)
            ->assertSee('No members yet')
            ->assertSee('Nobody owes anything')
            ->assertDontSee('of all members');
    }

    public function test_receptionists_see_members_and_their_actions_but_no_money(): void
    {
        $receptionist = User::factory()->create(['role' => UserRole::Receptionist]);
        $this->owingMember('Owes Omar');

        Livewire::actingAs($receptionist)->test(ReceptionistDashboard::class)
            ->assertSee(['Total members', 'Active members', 'Expired members'])
            ->assertSee(['Record payment', 'Add member', 'Renew member'])
            ->assertDontSee('Outstanding')
            ->assertDontSee('Revenue')
            ->assertDontSee('Add plan');
    }

    public function test_the_expenses_page_opens_the_form_when_asked(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin);

        // The Alpine flag is rendered server-side: open with ?create=1, closed without.
        $this->assertStringContainsString('showCreate: true', $this->get(route('expenses.index', ['create' => 1]))->assertOk()->getContent());
        $this->assertStringNotContainsString('showCreate: true', $this->get(route('expenses.index'))->getContent());
    }
}
