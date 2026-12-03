{{-- The list toolbar's search box (GET form: submits on Enter or change).
     Extra query values to keep (a filter chip) go in $keep. --}}
@props(['placeholder', 'action', 'keep' => []])

<form method="GET" action="{{ $action }}" role="search" class="relative flex min-w-[220px] flex-1">
    @foreach (array_filter($keep) as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <label class="relative flex w-full">
        <span class="sr-only">{{ $placeholder }}</span>
        <svg aria-hidden="true" class="pointer-events-none absolute left-3.5 top-3.5 h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" onchange="this.form.submit()"
               class="min-h-[44px] w-full border-gray-300 bg-white pl-10 text-base text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 sm:text-sm">
    </label>
</form>
