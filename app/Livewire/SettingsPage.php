<?php

namespace App\Livewire;

use App\Exceptions\InvalidPhoneNumberException;
use App\Models\ApplicationSetting;
use App\Services\PhoneNumberService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class SettingsPage extends Component
{
    use WithFileUploads;

    public string $application_name = '';

    public ?string $logo = null;

    /**
     * The pending upload (Livewire's temporary file), distinct from $logo
     * (the already-stored path) — kept separate so the existing logo stays
     * displayed until a new one is actually saved.
     */
    public mixed $logoUpload = null;

    public ?string $location = null;

    public ?string $email = null;

    public ?string $phone = null;

    public string $currency = '';

    public string $timezone = '';

    public string $default_theme = 'light';

    /**
     * "Also switch devices that picked their own theme": on save, stamps
     * theme_forced_at, and every browser drops its own choice once, on its
     * next page load (see the theme script in the layouts).
     */
    public bool $apply_theme_everywhere = false;

    public function mount(): void
    {
        $settings = ApplicationSetting::current();
        Gate::authorize('view', $settings);

        $this->application_name = $settings->application_name;
        $this->logo = $settings->logo;
        $this->location = $settings->location;
        $this->email = $settings->email;
        $this->phone = $settings->phone;
        $this->currency = $settings->currency;
        $this->timezone = $settings->timezone;
        $this->default_theme = $settings->default_theme->value;
    }

    public function save(PhoneNumberService $phoneNumbers): void
    {
        $settings = ApplicationSetting::current();
        Gate::authorize('update', $settings);

        $validated = $this->validate([
            'application_name' => ['required', 'string', 'max:255'],
            // Raster images only, by extension AND content: 'image' alone
            // would also accept bmp/gif, and SVG is excluded either way (it
            // can carry script). 2 MB and 2000px are far above what a
            // sidebar logo needs.
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=32,min_height=32,max_width=2000,max_height=2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            // Format/validity (libphonenumber) is enforced by PhoneNumberService
            // below, not here — same split as Member/User's phone.
            'phone' => ['nullable', 'string', 'max:20'],
            'currency' => ['required', 'string', 'max:3'],
            'timezone' => ['required', 'string', 'timezone'],
            'default_theme' => ['required', 'in:light,dark'],
        ], [
            'logoUpload.image' => __('The logo must be an image.'),
            'logoUpload.mimes' => __('The logo must be a PNG, JPG or WebP image.'),
            'logoUpload.max' => __('The logo must be 2 MB or smaller.'),
            'logoUpload.dimensions' => __('The logo must be between 32×32 and 2000×2000 pixels.'),
        ]);

        $data = collect($validated)->except('logoUpload')->all();

        if ($this->apply_theme_everywhere) {
            $data['theme_forced_at'] = now();
        }

        // An empty string, not null, is what a cleared Livewire text
        // property actually holds — the column's CHECK constraint only
        // auto-passes on a real NULL, not ''.
        if ($data['phone'] === '') {
            $data['phone'] = null;
        } elseif ($data['phone']) {
            try {
                $data['phone'] = $phoneNumbers->canonicalize($data['phone']);
            } catch (InvalidPhoneNumberException $e) {
                $this->addError('phone', $e->getMessage());

                return;
            }
        }

        $previousLogo = $settings->logo;

        if ($this->logoUpload) {
            $path = false;

            try {
                // The "media" disk is R2 in production and local storage
                // elsewhere (config/filesystems.php) — this code doesn't care
                // which. Stored as logos/<random 40-char name>.<extension from
                // the detected content type>, never the uploader's filename.
                $path = $this->logoUpload->store('logos', 'media');

                // store() returns false instead of throwing when the disk has
                // 'throw' => false — checked explicitly, or `false` would be
                // saved as the logo path.
                //
                // On R2, also sign a URL as a credentials check. Deliberately
                // not exists()/HeadObject: that needs read permission on the
                // R2 token, which has been broken (a live 401 on GetObject)
                // even while writes succeed. Signing happens locally and never
                // contacts R2, so it catches bad credentials without depending
                // on that read path.
                $disk = Storage::disk('media');

                if ($path !== false && $disk->providesTemporaryUrls()) {
                    $disk->temporaryUrl($path, now()->addMinutes(10));
                }
            } catch (\Throwable $e) {
                // Usually configuration (on R2: missing AWS_* keys or AWS_ENDPOINT
                // for R2) — logged so it can be diagnosed; the Admin just gets
                // a plain message.
                Log::error('Logo upload failed: '.$e->getMessage(), ['exception' => $e]);
                $path = false;
            }

            if ($path === false) {
                $this->addError('logoUpload', __("The logo couldn't be saved. Try again, and if it keeps failing, check the file storage settings."));

                return;
            }

            $data['logo'] = $path;
        }

        $settings->update($data);

        // Only once the new path is saved: deleting first would leave the
        // settings pointing at a file that no longer exists if the save
        // failed.
        if ($this->logoUpload && $previousLogo && $previousLogo !== $data['logo']) {
            Storage::disk('media')->delete($previousLogo);
        }

        $this->logo = $settings->fresh()->logo;
        $this->logoUpload = null;
        $this->apply_theme_everywhere = false;

        $this->dispatch('settings-saved');

        // The saving Admin sees the result straight away on this device,
        // whatever was stored here before.
        $this->dispatch('theme-saved', theme: $this->default_theme, forcedAt: $settings->theme_forced_at?->getTimestamp());
    }

    public function removeLogo(): void
    {
        $settings = ApplicationSetting::current();
        Gate::authorize('update', $settings);

        $previousLogo = $settings->logo;

        $settings->update(['logo' => null]);

        if ($previousLogo) {
            Storage::disk('media')->delete($previousLogo);
        }

        $this->logo = null;
        $this->logoUpload = null;
    }

    /** Currencies offered in the dropdown, code => name. */
    public const CURRENCIES = [
        'GMD' => 'Gambian dalasi',
        'XOF' => 'West African CFA franc',
        'SLE' => 'Sierra Leonean leone',
        'GNF' => 'Guinean franc',
        'NGN' => 'Nigerian naira',
        'GHS' => 'Ghanaian cedi',
        'LRD' => 'Liberian dollar',
        'USD' => 'US dollar',
        'EUR' => 'Euro',
        'GBP' => 'British pound',
    ];

    /**
     * The currency dropdown: the list above, plus the saved code if it is
     * something else (set before the dropdown existed), so it never
     * silently changes on the next save.
     *
     * @return array<string, string>
     */
    public function currencyOptions(): array
    {
        $options = self::CURRENCIES;

        if ($this->currency !== '' && ! isset($options[$this->currency])) {
            $options = [$this->currency => $this->currency] + $options;
        }

        return $options;
    }

    /**
     * Every timezone PHP knows (the same list the 'timezone' rule accepts),
     * labelled with its current offset from GMT: "Africa/Banjul (GMT+0)".
     *
     * @return array<string, string>
     */
    public function timezoneOptions(): array
    {
        $now = new \DateTimeImmutable('now');

        return collect(\DateTimeZone::listIdentifiers())
            ->mapWithKeys(function (string $zone) use ($now) {
                $offset = (new \DateTimeZone($zone))->getOffset($now);
                $sign = $offset < 0 ? '−' : '+';
                $hours = intdiv(abs($offset), 3600);
                $minutes = intdiv(abs($offset) % 3600, 60);

                return [$zone => str_replace('_', ' ', $zone).' (GMT'.$sign.$hours.($minutes ? ':'.str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) : '').')'];
            })
            ->all();
    }

    public function render(): View
    {
        return view('livewire.settings-page');
    }
}
