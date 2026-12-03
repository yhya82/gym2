{{-- "Overview" with today's date (in the gym's timezone) and the live pill.
     The page title ("Dashboard") is the h1 in the top bar, so this is h2. --}}
@php
    $settings = \App\Models\ApplicationSetting::current();
    $tz = in_array($settings->timezone, timezone_identifiers_list(), true) ? $settings->timezone : config('app.timezone');
@endphp
<div class="mb-1 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="border-l-[5px] border-brand-hot pl-3.5 text-[26px] font-extrabold leading-tight tracking-tight text-gray-900 dark:text-gray-100">{{ __('Overview') }}</h2>
        <p class="ml-[19px] mt-1 text-sm text-gray-500 dark:text-gray-400">{{ now($tz)->translatedFormat('l j F Y') }}</p>
    </div>
    <div class="flex min-h-[44px] items-center gap-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 text-sm font-medium text-gray-700 dark:text-gray-200">
        <span aria-hidden="true" class="{{ \App\Support\DashboardUi::LIVE_DOT }}"></span>
        {{ $live }}
    </div>
</div>
