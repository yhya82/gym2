@props(['active' => false])

@php
// Collapsed (desktop): icon only, centred; the label becomes sr-only
// (layouts/sidebar.blade.php). Both themes: the current page gets the
// orange edge — on an ink block (light) or an amber wash (dark).
// 44px tall on phones (thumb-sized), 38px on desktop.
$base = 'relative flex min-h-[44px] lg:min-h-[38px] items-center gap-3 border-l-[3px] px-3 text-sm font-semibold lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:gap-0 lg:sidebar-collapsed:px-0';
$classes = ($active ?? false)
    ? $base.' border-brand-hot bg-brand-ink text-indigo-400 dark:bg-indigo-400/15 dark:text-indigo-400'
    : $base.' border-transparent text-gray-700 hover:bg-gray-100 hover:text-gray-900 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-white [&>svg]:text-gray-500 dark:[&>svg]:text-stone-400';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>
