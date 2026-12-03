@php
    $field = 'mt-1.5 block min-h-[44px] w-full border-gray-300 bg-white text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 sm:text-sm';
    $label = 'block text-sm font-semibold text-gray-800 dark:text-gray-200';
    $error = 'mt-1 text-sm text-red-700 dark:text-red-400';
    $required = '<span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span>';
    $section = 'grid gap-6 border border-gray-200 border-t-[3px] border-t-indigo-500 bg-white p-6 dark:border-gray-700 dark:border-t-indigo-500 dark:bg-gray-800 md:grid-cols-3';
    $logoUrl = \App\Models\ApplicationSetting::urlFor($logo);
    $themes = [
        'light' => ['label' => __('Light'), 'ground' => 'bg-[#fffaf0]', 'side' => 'bg-white', 'card' => 'bg-white', 'line' => 'border-[#f1e4cc]'],
        'dark' => ['label' => __('Dark'), 'ground' => 'bg-[#12100d]', 'side' => 'bg-[#1c1915]', 'card' => 'bg-[#1c1915]', 'line' => 'border-[#2e2a23]'],
    ];
@endphp

{{-- The save bar reacts to unsaved edits (wire:dirty) and to a save. --}}
<div class="max-w-5xl space-y-5 pb-4" x-data="{ saved: false, confirmRemove: false }" x-on:settings-saved.window="saved = true; setTimeout(() => saved = false, 3000)">
    <x-page-intro :heading="__('Gym settings')" :description="__('Branding, contact information, and regional preferences.')" />

    @include('settings.partials.tabs', ['current' => 'settings.show'])

    <form wire:submit="save" class="space-y-5" x-on:input="saved = false">
        {{-- Branding --}}
        <section aria-labelledby="branding-heading" class="{{ $section }}">
            <div>
                <h3 id="branding-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ __('Branding') }}</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Shown in the sidebar, the browser tab and the sign-in page.') }}</p>
            </div>
            <div class="space-y-5 md:col-span-2">
                <div>
                    <label for="application_name" class="{{ $label }}">{{ __('Gym name') }} {!! $required !!}</label>
                    <input id="application_name" type="text" wire:model="application_name" required class="{{ $field }}">
                    @error('application_name') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <span class="{{ $label }}">{{ __('Logo') }}</span>
                    <div class="mt-1.5 flex flex-wrap items-center gap-4">
                        @if ($logoUpload && $logoUpload->isPreviewable())
                            <img src="{{ $logoUpload->temporaryUrl() }}" alt="{{ __('New logo preview') }}" class="h-16 w-16 border border-gray-200 object-cover dark:border-gray-600">
                        @elseif ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ __('Current logo') }}" class="h-16 w-16 border border-gray-200 object-cover dark:border-gray-600">
                        @else
                            {{-- No logo: the first letter, as the sidebar shows it --}}
                            <span aria-hidden="true" class="flex h-16 w-16 items-center justify-center bg-brand-ink text-2xl font-extrabold text-indigo-400">{{ mb_strtoupper(mb_substr($application_name ?: 'G', 0, 1)) }}</span>
                        @endif

                        <div class="flex flex-wrap gap-2">
                            <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 focus-within:ring-2 focus-within:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">
                                <x-icon name="download" class="h-4 w-4 rotate-180" />
                                {{ $logo || $logoUpload ? __('Change logo') : __('Upload logo') }}
                                <input type="file" wire:model="logoUpload" accept="image/png,image/jpeg,image/webp" class="sr-only">
                            </label>
                            @if ($logo && ! $logoUpload)
                                <button type="button" @click="confirmRemove = true" class="min-h-[44px] border border-red-200 px-4 text-sm font-semibold text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10">{{ __('Remove') }}</button>
                            @endif
                        </div>

                        <p class="basis-full text-sm text-gray-600 dark:text-gray-400">
                            <span wire:loading.remove wire:target="logoUpload">
                                @if ($logoUpload)
                                    <b class="font-semibold text-indigo-800 dark:text-indigo-300">{{ __('New logo ready. Save settings to use it.') }}</b>
                                @else
                                    {{ __('PNG, JPG or WebP · 32 to 2000 px · up to 2 MB. Without one, the first letter of the gym name is used.') }}
                                @endif
                            </span>
                            <span wire:loading wire:target="logoUpload">{{ __('Uploading…') }}</span>
                        </p>
                    </div>
                    @error('logoUpload') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Contact --}}
        <section aria-labelledby="contact-heading" class="{{ $section }}">
            <div>
                <h3 id="contact-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ __('Contact details') }}</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('How members can reach the gym. All optional.') }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 md:col-span-2">
                <div>
                    <label for="email" class="{{ $label }}">{{ __('Email') }}</label>
                    <input id="email" type="email" wire:model="email" autocomplete="email" class="{{ $field }}">
                    @error('email') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="{{ $label }}">{{ __('Phone') }}</label>
                    <input id="phone" type="tel" wire:model="phone" placeholder="835190199" class="{{ $field }}">
                    @error('phone') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="location" class="{{ $label }}">{{ __('Location') }}</label>
                    <input id="location" type="text" wire:model="location" placeholder="{{ __('Street, town') }}" class="{{ $field }}">
                    @error('location') <p class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Regional --}}
        <section aria-labelledby="regional-heading" class="{{ $section }}">
            <div>
                <h3 id="regional-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ __('Regional') }}</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('How money and dates appear across the app.') }}</p>
            </div>
            <div class="space-y-4 md:col-span-2">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="currency" class="{{ $label }}">{{ __('Currency') }} {!! $required !!}</label>
                        <select id="currency" wire:model="currency" class="{{ $field }}">
                            @foreach ($this->currencyOptions() as $code => $name)
                                <option value="{{ $code }}">{{ $code === $name ? $code : $code.' · '.__($name) }}</option>
                            @endforeach
                        </select>
                        @error('currency') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="timezone" class="{{ $label }}">{{ __('Timezone') }} {!! $required !!}</label>
                        <select id="timezone" wire:model="timezone" class="{{ $field }}">
                            @foreach ($this->timezoneOptions() as $zone => $zoneLabel)
                                <option value="{{ $zone }}">{{ $zoneLabel }}</option>
                            @endforeach
                        </select>
                        @error('timezone') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
                {{-- Live preview from the values chosen above, before saving --}}
                <p class="bg-gray-100 px-3 py-2.5 text-sm text-gray-700 dark:bg-gray-900/50 dark:text-gray-300"
                   x-data="{
                       now() {
                           try {
                               return new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: $wire.timezone }).format(new Date());
                           } catch (e) { return ''; }
                       },
                   }">
                    {{ __('Preview:') }}
                    <b class="font-semibold tabular-nums text-gray-900 dark:text-gray-100"><span x-text="$wire.currency">{{ $currency }}</span> 1,250.00</b>
                    · <span x-text="now()"></span>
                </p>
            </div>
        </section>

        {{-- Appearance --}}
        <section aria-labelledby="appearance-heading" class="{{ $section }}">
            <div>
                <h3 id="appearance-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ __('Appearance') }}</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('The gym’s theme. Devices where someone picked their own (with the moon button or the account menu) keep that choice, unless you tick the box below.') }}</p>
            </div>
            <div class="space-y-4 md:col-span-2">
            {{-- relative on the fieldset and cards keeps the visually hidden
                 legend and radios inside them; unanchored, they sat below the
                 page and made the whole window scroll when a card was clicked. --}}
            <fieldset class="relative grid gap-4 sm:grid-cols-2">
                <legend class="sr-only">{{ __('Default theme') }}</legend>
                @foreach ($themes as $value => $theme)
                    <label class="group relative cursor-pointer border border-gray-300 bg-white p-3 has-[:checked]:border-2 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:has-[:checked]:bg-indigo-500/10">
                        <input type="radio" name="default_theme" value="{{ $value }}" wire:model="default_theme" class="sr-only">
                        <span aria-hidden="true" class="relative block h-20 overflow-hidden border {{ $theme['ground'] }} {{ $theme['line'] }}">
                            <span class="absolute inset-x-0 top-0 h-3.5 bg-brand-bar"></span>
                            <span class="absolute bottom-0 left-0 top-3.5 w-1/4 {{ $theme['side'] }}"></span>
                            <span class="absolute left-[34%] top-6 h-2.5 w-[56%] {{ $theme['card'] }}"></span>
                            <span class="absolute left-[34%] top-11 h-6 w-[40%] border-t-2 border-brand-edge {{ $theme['card'] }}"></span>
                        </span>
                        <span class="mt-2.5 flex items-center justify-between text-sm font-bold text-gray-900 dark:text-gray-100">
                            <span>{{ $theme['label'] }}<span class="ml-1.5 hidden text-xs font-semibold text-indigo-700 group-has-[:checked]:inline dark:text-indigo-300">· {{ __('Selected') }}</span></span>
                            <span aria-hidden="true" class="h-[18px] w-[18px] rounded-full border-2 border-gray-400 group-has-[:checked]:border-[6px] group-has-[:checked]:border-indigo-500"></span>
                        </span>
                    </label>
                @endforeach
            </fieldset>

            <label class="flex cursor-pointer items-start gap-3 border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900/40">
                <input type="checkbox" wire:model="apply_theme_everywhere" class="mt-0.5 h-4 w-4 shrink-0 border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800">
                <span class="text-sm">
                    <span class="block font-semibold text-gray-900 dark:text-gray-100">{{ __('Also switch devices that picked their own theme') }}</span>
                    <span class="block text-gray-600 dark:text-gray-400">{{ __('On their next page load, every device drops its own choice and follows this setting. People can still switch again afterwards.') }}</span>
                </span>
            </label>
            </div>
        </section>

        {{-- Save bar: sticks to the bottom of the screen; lights up once something changes --}}
        <div class="sticky bottom-0 z-10 border-t border-gray-300 bg-white px-4 py-3 shadow-[0_-8px_20px_-14px_rgba(60,45,20,.4)] dark:border-gray-600 dark:bg-gray-800"
             wire:dirty.class="!bg-indigo-50 dark:!bg-indigo-950">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p role="status" class="text-sm font-semibold">
                    <span x-show="saved" x-cloak class="text-green-700 dark:text-green-400">{{ __('Settings saved.') }}</span>
                    <span x-show="! saved">
                        <span wire:dirty class="text-indigo-900 dark:text-indigo-200">{{ __('You have unsaved changes.') }}</span>
                        <span wire:dirty.remove class="text-gray-600 dark:text-gray-400">
                            @if ($logoUpload)
                                <span class="text-indigo-900 dark:text-indigo-200">{{ __('A new logo is waiting to be saved.') }}</span>
                            @else
                                {{ __('No changes yet.') }}
                            @endif
                        </span>
                    </span>
                </p>
                <div class="flex gap-2">
                    {{-- Discard = start again from what's saved --}}
                    <button type="button" x-on:click="window.location.reload()" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Discard') }}</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,logoUpload" class="min-h-[44px] bg-indigo-600 px-5 text-sm font-bold text-white hover:bg-indigo-700 disabled:opacity-50">{{ __('Save settings') }}</button>
                </div>
            </div>
        </div>
    </form>

    {{-- Remove logo: confirm first --}}
    @if ($logo)
        <template x-teleport="body">
            <div x-show="confirmRemove" x-cloak x-on:keydown.escape.window="confirmRemove = false">
                <x-confirm-dialog :title="__('Remove the logo?')" trap="confirmRemove">
                    {{ __('The sidebar and sign-in page will show the first letter of the gym name instead. You can upload a logo again any time.') }}
                    <x-slot:footer>
                        <button type="button" @click="confirmRemove = false" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                        <button type="button" wire:click="removeLogo" @click="confirmRemove = false" class="min-h-[44px] bg-red-700 px-4 text-sm font-bold text-white hover:bg-red-800">{{ __('Remove logo') }}</button>
                    </x-slot:footer>
                </x-confirm-dialog>
            </div>
        </template>
    @endif
</div>
