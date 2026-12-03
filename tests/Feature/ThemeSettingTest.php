<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\SettingsPage;
use App\Models\ApplicationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Settings › Appearance: saving applies on the Admin's device, and "also
 * switch devices that picked their own" stamps theme_forced_at, which the
 * page-load script compares against what each browser has seen.
 */
class ThemeSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_the_theme_applies_it_on_this_device(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        Livewire::actingAs($admin)
            ->test(SettingsPage::class)
            ->set('default_theme', 'dark')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('theme-saved', theme: 'dark', forcedAt: null);

        $this->assertNull(ApplicationSetting::current()->fresh()->theme_forced_at);
    }

    public function test_the_box_switches_every_device(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        Livewire::actingAs($admin)
            ->test(SettingsPage::class)
            ->set('default_theme', 'dark')
            ->set('apply_theme_everywhere', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('apply_theme_everywhere', false);

        $forcedAt = ApplicationSetting::current()->fresh()->theme_forced_at;
        $this->assertNotNull($forcedAt);

        // Every page carries it for the theme script.
        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('window.__themeForcedAt = '.$forcedAt->getTimestamp(), false);
    }

    public function test_the_settings_page_explains_the_choice(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/settings')
            ->assertOk()
            ->assertSee('Also switch devices that picked their own theme');
    }
}
