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
 * Settings > General in the Amber layout: currency and timezone dropdowns,
 * the save bar, and an in-page confirmation for removing the logo.
 */
class SettingsRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    public function test_the_page_shows_the_sections_dropdowns_and_save_bar(): void
    {
        Livewire::actingAs($this->admin())->test(SettingsPage::class)
            ->assertSee(['Branding', 'Contact details', 'Regional', 'Appearance'])
            ->assertSee('GMD · Gambian dalasi')
            ->assertSee('Africa/Banjul (GMT+0)')
            ->assertSee('Save settings')
            ->assertSee('No changes yet.')
            ->assertDontSee('wire:confirm', false);
    }

    public function test_a_saved_currency_outside_the_list_is_kept_as_an_option(): void
    {
        ApplicationSetting::current()->update(['currency' => 'MAD']);

        $component = Livewire::actingAs($this->admin())->test(SettingsPage::class);
        $options = $component->instance()->currencyOptions();

        $this->assertSame('MAD', array_key_first($options));
        $this->assertArrayHasKey('GMD', $options);

        // Saving without touching the dropdown keeps it.
        $component->call('save')->assertHasNoErrors();
        $this->assertSame('MAD', ApplicationSetting::current()->fresh()->currency);
    }

    public function test_every_timezone_the_validation_accepts_is_offered(): void
    {
        $options = Livewire::actingAs($this->admin())->test(SettingsPage::class)->instance()->timezoneOptions();

        $this->assertSame(\DateTimeZone::listIdentifiers(), array_keys($options));
    }

    public function test_choosing_a_currency_and_timezone_from_the_dropdowns_saves_them(): void
    {
        Livewire::actingAs($this->admin())->test(SettingsPage::class)
            ->set('currency', 'XOF')
            ->set('timezone', 'Africa/Dakar')
            ->set('default_theme', 'dark')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('settings-saved');

        $settings = ApplicationSetting::current()->fresh();
        $this->assertSame('XOF', $settings->currency);
        $this->assertSame('Africa/Dakar', $settings->timezone);
        $this->assertSame('dark', $settings->default_theme->value);
    }
}
