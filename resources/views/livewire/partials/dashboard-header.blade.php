{{-- "Overview" on the left, today's date (in the gym's timezone) on the
     right. The page title ("Dashboard") is the h1 in the top bar, so this
     is h2. --}}
@php
    $settings = \App\Models\ApplicationSetting::current();
    $tz = in_array($settings->timezone, timezone_identifiers_list(), true) ? $settings->timezone : config('app.timezone');
    $today = now($tz);
@endphp
<div class="mb-1 flex flex-wrap items-center justify-between gap-3">
    <h2 class="border-l-[5px] border-brand-hot pl-3.5 text-[26px] font-extrabold leading-tight tracking-tight text-gray-900 dark:text-gray-100">{{ __('Overview') }}</h2>
    <p class="flex min-h-[44px] items-center gap-2 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200">
        <x-icon name="calendar" aria-hidden="true" class="h-4 w-4 shrink-0 text-indigo-600 dark:text-indigo-400" />
        <time datetime="{{ $today->toDateString() }}">{{ $today->translatedFormat('l j F Y') }}</time>
    </p>
</div>
