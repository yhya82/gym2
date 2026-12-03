{{-- One cell of <x-list.row>. label: shown above the value on phones
     (the header row is hidden there). primary: the row's title — full
     width on phones, clear of the actions button. actions: the ⋯ menu
     cell, pinned top-right on phones. --}}
@props(['label' => null, 'align' => null, 'primary' => false, 'actions' => false])

<div role="cell" {{ $attributes->class([
    'min-w-0',
    'md:text-right' => $align === 'right',
    'col-span-2 pr-12 md:col-span-1 md:pr-0' => $primary,
    'absolute right-3 top-2.5 md:static' => $actions,
]) }}>
    @if ($label && ! $primary && ! $actions)
        <span class="block text-xs text-gray-500 dark:text-gray-400 md:hidden">{{ $label }}</span>
    @endif
    {{ $slot }}
</div>
