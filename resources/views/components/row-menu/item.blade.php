{{-- One entry in <x-row-menu>: a link when given href, otherwise a button
     (wire:click / @click pass straight through). danger = red, for
     destructive actions; keep those last, after a divider. --}}
@props(['href' => null, 'danger' => false])

@php
    $classes = 'flex min-h-[40px] w-full items-center px-4 text-left text-sm '.($danger
        ? 'font-semibold text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10'
        : 'font-medium text-gray-800 hover:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-700');
@endphp

@if ($href)
    <a role="menuitem" href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button role="menuitem" type="button" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
