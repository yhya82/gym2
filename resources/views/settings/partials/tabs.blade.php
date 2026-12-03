{{-- General | Security Center — shared by both Settings pages.
     $current is passed in rather than read from request()->routeIs(): both
     pages include this from a Livewire component, and on a Livewire
     re-render the current route is Livewire's update endpoint. --}}
<nav aria-label="{{ __('Settings sections') }}" class="flex gap-1 border-b border-gray-300 dark:border-gray-600">
    @foreach ([
        ['route' => 'settings.show', 'label' => __('General')],
        ['route' => 'settings.security', 'label' => __('Security Center')],
    ] as $item)
        @php $active = $item['route'] === $current; @endphp
        <a
            href="{{ route($item['route']) }}"
            wire:navigate
            @if ($active) aria-current="page" @endif
            @class([
                '-mb-px flex min-h-[44px] items-center px-4 text-sm border-b-[3px]',
                'border-indigo-500 font-bold text-gray-900 dark:text-gray-100' => $active,
                'border-transparent font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100' => ! $active,
            ])
        >{{ $item['label'] }}</a>
    @endforeach
</nav>
