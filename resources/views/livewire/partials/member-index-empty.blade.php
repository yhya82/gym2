{{-- No members to show: why, and what to do next. --}}
<div class="px-5 py-12 text-center text-sm text-gray-600 dark:text-gray-300">
    @if ($search !== '' || $status !== 'all')
        <p>{{ __('No members match this search or filter.') }}</p>
        <button type="button" wire:click="clearFilters" class="mt-3 min-h-[44px] border border-gray-300 bg-white px-4 font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">{{ __('Clear filters') }}</button>
    @else
        <p>{{ __('No members yet. Create your first member to get started.') }}</p>
    @endif
</div>
