{{-- Filter chips as links (server-rendered pages). chips: [key => [label, count]];
     $param: the query key; other query values (search) are kept. --}}
@props(['chips', 'current', 'param' => 'filter', 'label'])

<div role="group" aria-label="{{ $label }}" class="-mx-4 flex overflow-x-auto px-4 sm:mx-0 sm:px-0">
    <div class="flex border border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-800">
        @foreach ($chips as $key => [$text, $count])
            <a href="{{ request()->fullUrlWithQuery([$param => $key === 'all' ? null : $key, 'page' => null]) }}"
               @if ($current === $key) aria-current="true" @endif
               @class([
                   'flex min-h-[42px] shrink-0 items-center gap-1 whitespace-nowrap px-3.5 text-sm font-semibold',
                   'bg-indigo-400 text-brand-ink' => $current === $key,
                   'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-gray-100' => $current !== $key,
               ])>
                {{ $text }} @if ($count !== null)<span class="font-medium opacity-80">{{ $count }}</span>@endif
            </a>
        @endforeach
    </div>
</div>
