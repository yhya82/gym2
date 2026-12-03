{{-- A row's "⋯" actions menu. The panel is teleported to <body> and
     anchored to the button, so a table's scroll box never clips it.
     Items: <x-row-menu.item> (and <x-row-menu.divider>) in the slot.
     Any click inside the panel closes it. --}}
@props(['label'])

<div x-data="{ open: false }" class="flex justify-end" @keydown.escape.window="open = false">
    <button
        x-ref="trigger"
        type="button"
        @click="open = ! open"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        aria-label="{{ $label }}"
        class="flex h-10 w-10 items-center justify-center border border-gray-200 bg-white text-gray-600 hover:border-gray-400 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-gray-500 dark:hover:text-gray-100"
    >
        <svg aria-hidden="true" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
    </button>

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            x-anchor.bottom-end.offset.4="$refs.trigger"
            x-transition.opacity.duration.100ms
            @click.outside="if (! $refs.trigger.contains($event.target)) open = false"
            @click="open = false"
            role="menu"
            class="z-50 w-56 border border-gray-300 bg-white py-1.5 shadow-lg dark:border-gray-600 dark:bg-gray-800"
        >
            {{ $slot }}
        </div>
    </template>
</div>
