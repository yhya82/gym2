{{-- The heading block at the top of a page, styled like the dashboard's
     "Overview": orange rule, bold heading, a one-line description under it,
     and the page's buttons (the slot) on the right — they drop underneath
     on narrow screens. The page title itself is the h1 in the top bar, so
     this heading is an h2.
     The description is hidden on phones to save space; pass
     :keepOnPhone="true" when it carries live information (e.g. an unread count). --}}
@props(['heading', 'description' => null, 'keepOnPhone' => false])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-end justify-between gap-3']) }}>
    <div class="min-w-0">
        <h2 class="border-l-[5px] border-brand-hot pl-3.5 text-[26px] font-extrabold leading-tight tracking-tight text-gray-900 dark:text-gray-100">{{ $heading }}</h2>
        @if ($description)
            <p @class(['ml-[19px] mt-1 text-sm text-gray-500 dark:text-gray-400', 'hidden md:block' => ! $keepOnPhone])>{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
