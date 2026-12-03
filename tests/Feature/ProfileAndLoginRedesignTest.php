<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Profile pages, the top bar's account menu and the sign-in page in the
 * Amber layout.
 */
class ProfileAndLoginRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_menu_is_on_every_page_with_the_password_box(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Head Admin']);

        $html = $this->actingAs($admin)->get('/members')->assertOk()->getContent();

        $this->assertStringContainsString('Account menu for Head Admin', $html);
        $this->assertStringContainsString('My profile', $html);
        $this->assertStringContainsString('Appearance on this device', $html);
        // Mounted once, in the layout, so "Change password" works anywhere.
        $this->assertSame(1, substr_count($html, "x-on:open-modal.window=\"\$event.detail == 'change-password'"));
    }

    public function test_your_own_profile_shows_sign_in_and_password(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Head Admin']);

        $this->actingAs($admin)->get('/profile')
            ->assertOk()
            ->assertSee(['Your account', 'My details', 'Sign-in &amp; password', 'Last login before this one'], false)
            ->assertDontSee('Deactivate…');
    }

    public function test_a_staff_profile_shows_account_status_and_a_deactivate_confirmation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $staff = User::factory()->create(['role' => UserRole::Receptionist, 'name' => 'Awa Ceesay']);

        $this->actingAs($admin)->get(route('users.show', $staff))
            ->assertOk()
            ->assertSee(['User details', 'Account status', 'Failed attempts', 'Recent activity'])
            ->assertSee('Deactivate Awa Ceesay?')
            ->assertDontSee('return confirm(', false);
    }

    public function test_the_sign_in_page_uses_the_new_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(['Sign in', 'Run your gym from one place.', 'Forgot your password?', 'Staff accounts are created by an Admin']);
    }
}
