<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Livewire\MemberIndex;
use App\Livewire\RecordPaymentModal;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The payment box opened from the Members list and the dashboard.
 */
class RecordPaymentModalTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->create(['role' => UserRole::Receptionist]);
    }

    /** A member on a 1,000 plan who has paid $paid of it. */
    private function memberOwing(string $name, string $paid, MembershipStatus $status = MembershipStatus::Active): Member
    {
        $plan = Plan::factory()->create(['price' => '1000.00', 'duration_days' => 30]);
        $member = Member::factory()->create(['full_name' => $name, 'status' => $status]);

        Subscription::factory()->create([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'plan_price' => '1000.00',
            'amount_paid' => $paid,
            'balance' => bcsub('1000.00', $paid, 2),
            'status' => $status,
            'start_date' => now()->subDays(5),
            'expiry_date' => $status === MembershipStatus::Active ? now()->addDays(25) : now()->subDay(),
        ]);

        return $member;
    }

    public function test_pay_in_full_clears_the_balance(): void
    {
        $member = $this->memberOwing('Lamin Jallow', '400.00');

        Livewire::actingAs($this->staff)
            ->test(RecordPaymentModal::class)
            ->call('open', $member->id)
            ->assertSee(['Lamin Jallow', 'Pay in full', 'Part payment'])
            ->call('record')
            ->assertHasNoErrors()
            ->assertDispatched('payment-recorded')
            ->assertSee(['Payment recorded', 'Paid in full.']);

        $this->assertSame('600.00', Payment::sole()->amount);
        $this->assertSame('0.00', $member->currentSubscription()->first()->balance);
    }

    public function test_a_part_payment_leaves_the_rest_owing_and_cannot_exceed_it(): void
    {
        $member = $this->memberOwing('Awa Ceesay', '400.00');

        Livewire::actingAs($this->staff)
            ->test(RecordPaymentModal::class)
            ->call('open', $member->id)
            ->set('mode', 'part')
            ->set('amount', '700')
            ->call('record')
            ->assertHasErrors('amount')
            ->assertSee('more than the')
            ->set('amount', '250')
            ->call('record')
            ->assertHasNoErrors()
            ->assertSee('They still owe');

        $this->assertSame('350.00', $member->currentSubscription()->first()->balance);
    }

    public function test_an_expired_member_is_offered_renew_instead(): void
    {
        $member = $this->memberOwing('Old Member', '400.00', MembershipStatus::Expired);

        Livewire::actingAs($this->staff)
            ->test(RecordPaymentModal::class)
            ->call('open', $member->id)
            ->assertSee(['This membership has expired', 'Renew instead'])
            ->call('record')
            ->assertHasErrors('amount')
            ->call('renewInstead')
            ->assertDispatched('renew-member', memberId: $member->id);

        $this->assertSame(0, Payment::count());
    }

    public function test_opened_from_the_dashboard_it_lists_members_who_owe_first(): void
    {
        $this->memberOwing('Small Debt', '900.00');
        $this->memberOwing('Big Debt', '100.00');
        $paidUp = $this->memberOwing('Paid Up', '1000.00');

        Livewire::actingAs($this->staff)
            ->test(RecordPaymentModal::class)
            ->call('open', null, true)
            ->assertSee('2 members owe')
            ->assertSeeInOrder(['Big Debt', 'Small Debt'])
            ->assertDontSee('Paid Up')
            ->set('owingOnly', false)
            ->assertSeeInOrder(['Big Debt', 'Small Debt', 'Paid Up'])
            ->call('choose', $paidUp->id)
            ->assertSee('Nothing is owed on this membership')
            ->call('back')
            ->assertSee('Record a payment');
    }

    public function test_the_list_stops_at_five_and_links_to_the_full_members_list(): void
    {
        foreach (range(1, 7) as $n) {
            $this->memberOwing("Debtor {$n}", (string) ($n * 100).'.00');
        }

        $box = Livewire::actingAs($this->staff)
            ->test(RecordPaymentModal::class)
            ->call('open', null, true);

        $this->assertCount(RecordPaymentModal::LIMIT, $box->instance()->candidates);
        $box->assertSee('Showing 5 of 7.')
            ->assertSee('See all 7 in the Members list')
            ->assertSeeHtml(e(route('members.index', ['status' => 'owing'])))
            ->assertSeeInOrder(['Debtor 1', 'Debtor 5']) // biggest balance first
            ->assertDontSee('Debtor 6')
            ->set('search', 'Debtor 7')
            ->assertSee('Debtor 7')
            ->assertDontSee('Showing')
            ->assertSeeHtml(e(route('members.index', ['status' => 'owing', 'search' => 'Debtor 7'])));
    }

    public function test_the_members_list_has_collect_for_owing_rows_and_refreshes_after_a_payment(): void
    {
        $owing = $this->memberOwing('Lamin Jallow', '400.00');

        $list = Livewire::actingAs($this->staff)->test(MemberIndex::class)
            ->assertSee(['Collect', 'Record payment…'])
            ->assertSeeHtml("\$dispatch('record-payment', { memberId: {$owing->id} })");

        Livewire::actingAs($this->staff)->test(RecordPaymentModal::class)->call('open', $owing->id)->call('record');

        $list->dispatch('payment-recorded')->assertDontSee('Collect Lamin');
        $this->assertSame(0, $list->instance()->counts['owing']);
    }

    public function test_the_dashboard_buttons_open_the_payment_box(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->memberOwing('Lamin Jallow', '400.00');

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            // Quick action "Record payment" (attribute is escaped by Blade)
            ->assertSee("wire:click=\"\$dispatch(&#039;record-payment&#039;)\"", false)
            // Outstanding › Collect
            ->assertSee("\$dispatch('record-payment', { owingOnly: true })", false)
            ->assertSee('Collect');
    }
}
