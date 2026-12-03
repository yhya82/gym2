{{-- The Amber list table. columns: [['label' => …, 'w' => '1.5fr', 'align' => 'right'|null], …].
     actions: add the right-hand Actions column. On md and up it's a grid
     table (the row template is shared through --cols, so <x-list.row>
     lines up); below md each row folds into a small card of labelled
     values (see <x-list.cell>). Rows go in the slot; `empty` shows when
     there are none. --}}
@props(['columns', 'actions' => false, 'min' => '0px', 'label' => null, 'empty' => null])

@php
    $template = collect($columns)->map(fn ($c) => 'minmax(0,'.($c['w'] ?? '1fr').')')->implode(' ').($actions ? ' 72px' : '');
@endphp

<div {{ $attributes->merge(['class' => 'border border-gray-200 border-t-[3px] border-t-indigo-500 bg-white dark:border-gray-700 dark:border-t-indigo-500 dark:bg-gray-800 md:overflow-x-auto']) }}
     style="--cols: {{ $template }}; --list-min: {{ $min }}">
    <div role="table" @if ($label) aria-label="{{ $label }}" @endif class="md:min-w-[var(--list-min)]">
        <div role="row" class="hidden gap-3 bg-gray-100 px-5 py-3 text-xs font-semibold uppercase tracking-[.06em] text-gray-900 dark:bg-gray-900/60 dark:text-gray-100 md:grid md:[grid-template-columns:var(--cols)]">
            @foreach ($columns as $column)
                <span role="columnheader" @class(['text-right' => ($column['align'] ?? null) === 'right'])>{{ $column['label'] }}</span>
            @endforeach
            @if ($actions)
                <span role="columnheader" class="text-right">{{ __('Actions') }}</span>
            @endif
        </div>

        @if (trim($slot) === '' && $empty)
            <div class="px-5 py-12 text-center text-sm text-gray-600 dark:text-gray-300">{{ $empty }}</div>
        @else
            {{ $slot }}
        @endif
    </div>
</div>
