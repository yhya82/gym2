<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The grouped sidebar: what each role sees, the expired-members badge and
 * the signed-in user card.
 */
class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_sees_every_group_and_the_expired_badge(): void
    {
        Cache::flush();
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Head Admin']);
        Member::factory()->count(2)->create(['status' => MembershipStatus::Expired]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Overview', 'Front desk', 'Business', 'Admin'])
            ->assertSee('2 expired')
            ->assertSee(route('audit-logs.index'), false)
            ->assertSee('Administrator · Profile', false);
    }

    public function test_a_receptionist_sees_only_their_own_links(): void
    {
        Cache::flush();
        $receptionist = User::factory()->create(['role' => UserRole::Receptionist]);

        $response = $this->actingAs($receptionist)->get('/dashboard')->assertOk();

        $response->assertSee(route('members.index'), false)
            ->assertSee('Front desk')
            ->assertSee('Manager · Profile', false)
            ->assertDontSee(route('payments.index'), false)
            ->assertDontSee(route('plans.index'), false)
            ->assertDontSee(route('settings.show'), false);
    }
}
