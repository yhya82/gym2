@props(['active' => false])

@php
// Collapsed (desktop): icon only, centred — the label span is hidden by
// lg:sidebar-collapsed:hidden in layouts/sidebar.blade.php.
$base = 'flex min-h-[44px] items-center gap-3 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:gap-0 px-3 border-l-[3px] text-sm font-semibold';
// Active: the dark ink block with amber text, as in the Amber design's nav.
$classes = ($active ?? false)
            ? $base.' border-brand-hot bg-brand-ink text-indigo-400 dark:bg-indigo-500/15 dark:text-indigo-300'
            : $base.' border-transparent text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
