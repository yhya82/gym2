<ul>
    @forelse ($events as $event)
        @php [$badge, $badgeClass] = $badgeFor($event->action); @endphp
        <li wire:key="event-{{ $event->id }}" @class([
            'flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-l-4 border-b-gray-100 px-6 py-3.5 last:border-b-0 dark:border-b-gray-700',
            'border-l-red-600 dark:border-l-red-500' => \App\Support\AuditActions::isThreat($event->action),
            'border-l-transparent' => ! \App\Support\AuditActions::isThreat($event->action),
        ])>
            <span class="min-w-[96px] px-2 py-0.5 text-center text-xs font-semibold {{ $badgeClass }}">{{ $badge }}</span>
            <span class="flex-1 text-sm text-gray-700 dark:text-gray-200">{{ $event->description }}</span>
            <span class="whitespace-nowrap text-sm text-gray-500 dark:text-gray-400" title="{{ $event->created_at->toDayDateTimeString() }}">{{ $event->created_at->diffForHumans() }}</span>
        </li>
    @empty
        <li class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('No security events yet.') }}</li>
    @endforelse
</ul>
