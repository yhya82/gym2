{{-- An in-page confirmation box (in place of the browser's confirm()).
     The caller decides when it shows — @if for Livewire state, or wrap it
     in x-show for Alpine — and puts the buttons in the footer slot.
     tone: red (destructive, the default) or green (export). --}}
@props(['title', 'tone' => 'red', 'note' => null, 'trap' => 'true'])

@php
    $edge = $tone === 'green' ? 'border-t-green-700' : 'border-t-red-700';
    $id = 'confirm-'.\Illuminate\Support\Str::random(6);
@endphp

<div {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center bg-brand-ink/45 p-4']) }}>
    <div role="dialog" aria-modal="true" aria-labelledby="{{ $id }}" x-trap.noscroll="{{ $trap }}"
         class="w-full max-w-md border-t-[3px] {{ $edge }} bg-white shadow-2xl dark:bg-gray-800">
        <div class="px-6 pb-2 pt-5">
            <h3 id="{{ $id }}" class="text-lg font-extrabold tracking-tight text-gray-900 dark:text-gray-100">{{ $title }}</h3>
            <div class="mt-1.5 text-sm text-gray-600 dark:text-gray-300">{{ $slot }}</div>
            @if ($note)
                <p class="mt-3 bg-indigo-50 px-3 py-2 text-[13px] text-indigo-900 dark:bg-indigo-500/10 dark:text-indigo-200">{{ $note }}</p>
            @endif
        </div>
        <div class="flex flex-wrap justify-end gap-2 px-6 pb-5 pt-4">
            {{ $footer }}
        </div>
    </div>
</div>
