<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button @click="open = ! open" class="relative flex h-10 w-10 items-center justify-center border border-brand-ink/25 text-brand-ink hover:bg-white/30" aria-label="Notifications">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        @if ($this->unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 inline-flex items-center justify-center h-4 min-w-4 px-1 rounded-full bg-red-500 text-white text-[10px] font-semibold leading-none">
                {{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        {{-- Phones: pinned under the top bar, full width less a margin, so it
             never runs off the screen. Wider screens: drops from the bell. --}}
        class="fixed inset-x-3 top-[4.5rem] z-50 border border-gray-300 bg-white shadow-xl dark:border-gray-600 dark:bg-gray-800 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-96"
        style="display: none;"
    >
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between gap-3">
            <span class="font-bold text-sm text-gray-900 dark:text-gray-100">{{ __('Notifications') }}</span>
            @if ($this->unreadCount > 0)
                <button wire:click="markAllRead" class="min-h-[36px] text-xs font-semibold text-indigo-700 dark:text-indigo-300 hover:underline">
                    {{ __('Mark all as read') }}
                </button>
            @endif
        </div>

        <div class="max-h-[60vh] overflow-y-auto overscroll-contain divide-y divide-gray-200 dark:divide-gray-700 sm:max-h-80">
            @forelse ($this->notifications as $notification)
                <div wire:key="notification-{{ $notification->id }}" class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="break-words leading-snug">{{ $notification->message }}</p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    <button
                        wire:click="markAsRead({{ $notification->id }})"
                        title="{{ __('Mark as read') }}"
                        aria-label="{{ __('Mark as read') }}"
                        class="shrink-0 flex h-9 w-9 -mr-2 -mt-1.5 items-center justify-center text-gray-500 dark:text-gray-400 hover:bg-gray-100 hover:text-indigo-700 dark:hover:bg-gray-700 dark:hover:text-indigo-300"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </button>
                </div>
            @empty
                <p class="px-4 py-6 text-sm text-center text-gray-600 dark:text-gray-400">{{ __('No unread notifications.') }}</p>
            @endforelse
        </div>

        {{-- Only the newest few are listed here; the rest are a click away. --}}
        @php $more = $this->unreadCount - $this->notifications->count(); @endphp
        <div class="border-t border-gray-200 dark:border-gray-700 px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
            @if ($more > 0)
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" wire:navigate class="font-medium text-gray-700 dark:text-gray-300 hover:underline">
                    {{ trans_choice('+ :count more unread|+ :count more unread', $more) }}
                </a>
            @else
                <span></span>
            @endif
            <a href="{{ route('notifications.index') }}" wire:navigate class="font-semibold text-indigo-700 dark:text-indigo-300 hover:underline">
                {{ __('View all notifications') }} →
            </a>
        </div>
    </div>
</div>
