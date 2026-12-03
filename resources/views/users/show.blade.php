@use('App\Support\AuditActions')

<x-app-layout :title="$user->name">
    <div class="max-w-5xl space-y-5">
        <a href="{{ route('users.index') }}" wire:navigate class="inline-flex min-h-[32px] items-center gap-1 text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300">
            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
            {{ __('Back to Users') }}
        </a>

        {{-- Identity, details and account status --}}
        <livewire:profile-details :user="$user" />

        <section aria-labelledby="activity-heading" class="border border-gray-200 border-t-[3px] border-t-indigo-500 bg-white dark:border-gray-700 dark:border-t-indigo-500 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-3 px-6 pb-2 pt-5">
                <h2 id="activity-heading" class="text-base font-extrabold text-gray-900 dark:text-gray-100">{{ __('Recent activity') }}</h2>
                <a href="{{ route('audit-logs.index', ['user' => $user->id]) }}" wire:navigate class="text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300">{{ __('Full history') }} →</a>
            </div>
            <ul>
                @forelse ($recentActivity as $log)
                    <li class="flex flex-wrap items-start gap-x-3 gap-y-1 border-t border-gray-200 px-6 py-3 dark:border-gray-700">
                        <span class="w-32 shrink-0 text-sm text-gray-600 dark:text-gray-400" title="{{ $log->created_at->toDayDateTimeString() }} UTC">{{ $log->created_at->diffForHumans() }}</span>
                        <span class="shrink-0 px-2 py-0.5 text-xs font-bold {{ AuditActions::badgeClasses($log->action) }}">{{ AuditActions::label($log->action) }}</span>
                        <span class="min-w-[200px] flex-1 text-sm text-gray-800 dark:text-gray-200">{{ $log->description }}</span>
                    </li>
                @empty
                    <li class="border-t border-gray-200 px-6 py-8 text-center text-sm text-gray-600 dark:border-gray-700 dark:text-gray-400">{{ __('No activity recorded yet.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

</x-app-layout>
