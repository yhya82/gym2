<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Plan;
use App\Models\User;
use App\Services\MemberRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The Amber list pages (Plans, Payments, Expenses, Users): filter chips with
 * counts, the ⋯ row menus and in-page confirmations in place of confirm().
 */
class ListPagesRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin, 'name' => 'Head Admin']);
    }

    public function test_plans_use_the_row_menu_and_a_delete_confirmation(): void
    {
        Plan::factory()->create(['plan_name' => 'Monthly']);

        $this->actingAs($this->admin())->get('/plans')
            ->assertOk()
            ->assertSee('Actions for Monthly')
            ->assertSee('Delete the Monthly plan?')
            ->assertSee('Members already on Monthly keep it until their membership ends.')
            ->assertDontSee('return confirm(', false);
    }

    public function test_payments_filter_by_period_with_counts(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $plan = Plan::factory()->create(['price' => '100.00', 'duration_days' => 30]);
        $register = app(MemberRegistrationService::class);
        $register->register('Today Tijan', '835190101', $plan, now(), '100.00', $admin);
        $register->register('Old Ousman', '835190102', $plan, now()->subDays(60), '100.00', $admin);

        $response = $this->get('/payments')->assertOk();
        $this->assertSame(2, $response->viewData('counts')['all']);
        $this->assertSame(1, $response->viewData('counts')['today']);
        $this->assertSame(1, $response->viewData('counts')['30d']);

        // The listed payments (not the whole page: the notifications panel
        // names newly registered members too).
        $listed = fn (string $url) => $this->get($url)->assertOk()->viewData('payments')->pluck('member.full_name')->all();

        $this->assertSame(['Today Tijan'], $listed('/payments?period=today'));
        // An unknown period is just "all".
        $this->assertCount(2, $listed('/payments?period=forever'));
    }

    public function test_expenses_filter_by_category_and_keep_a_deleted_categorys_name(): void
    {
        $admin = $this->admin();
        $rent = ExpenseCategory::create(['name' => 'Rent']);
        $power = ExpenseCategory::create(['name' => 'Electricity']);
        Expense::create(['expense_category_id' => $rent->id, 'amount' => '1200.00', 'expense_date' => now()->toDateString(), 'created_by' => $admin->id]);
        Expense::create(['expense_category_id' => $power->id, 'amount' => '310.50', 'expense_date' => now()->toDateString(), 'created_by' => $admin->id]);

        $this->actingAs($admin);
        $response = $this->get('/expenses')->assertOk()->assertSee('Manage categories');
        $this->assertSame(1, (int) $response->viewData('categoryCounts')[$rent->id]);

        $this->get('/expenses?category='.$rent->id)
            ->assertSee('1,200.00')
            ->assertDontSee('310.50');

        $power->delete();
        $this->get('/expenses')->assertSee('Electricity')->assertSee('310.50');
    }

    public function test_users_filter_by_role_and_the_only_admin_cannot_be_deactivated(): void
    {
        $admin = $this->admin();
        User::factory()->create(['role' => UserRole::Receptionist, 'name' => 'Awa Ceesay']);

        $this->actingAs($admin);
        $response = $this->get('/users')->assertOk();
        $this->assertSame(['all' => 2, 'admin' => 1, 'receptionist' => 1], $response->viewData('counts'));

        $response
            ->assertSee('Deactivate Awa Ceesay?')
            ->assertSee('You cannot deactivate your own account.')
            ->assertDontSee('return confirm(', false);

        $this->get('/users?role=receptionist')->assertSee('Awa Ceesay')->assertDontSee('Head Admin</a>', false);
    }
}
