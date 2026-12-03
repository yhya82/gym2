{{-- A confirmation that submits a form (delete, deactivate…), for the
     server-rendered list pages. The page's x-data holds `confirm`; a menu
     item sets it to this dialog's key and Cancel / Escape clear it. --}}
@props(['key', 'action', 'method' => 'DELETE', 'title', 'cta', 'note' => null, 'tone' => 'red'])

<template x-teleport="body">
    <div x-show="confirm === @js($key)" x-cloak x-on:keydown.escape.window="confirm = null">
        <x-confirm-dialog :title="$title" :tone="$tone" :note="$note" trap="confirm === {{ \Illuminate\Support\Js::from($key) }}">
            {{ $slot }}
            <x-slot:footer>
                <button type="button" x-on:click="confirm = null" class="min-h-[44px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Cancel') }}</button>
                <form method="POST" action="{{ $action }}">
                    @csrf
                    @method($method)
                    <button type="submit" @class([
                        'min-h-[44px] px-4 text-sm font-bold text-white',
                        'bg-red-700 hover:bg-red-800' => $tone === 'red',
                        'bg-green-700 hover:bg-green-800' => $tone === 'green',
                    ])>{{ $cta }}</button>
                </form>
            </x-slot:footer>
        </x-confirm-dialog>
    </div>
</template>
