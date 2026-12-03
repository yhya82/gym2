{{-- One row of <x-list.table>: a grid on md+ (columns from --cols), a
     two-column card below md, with the actions menu pinned top-right. --}}
<div role="row" {{ $attributes->merge(['class' => 'relative grid grid-cols-2 gap-x-3 gap-y-1.5 border-t border-gray-200 px-4 py-3 text-sm dark:border-gray-700 md:items-center md:gap-3 md:px-5 md:[grid-template-columns:var(--cols)]']) }}>
    {{ $slot }}
</div>
