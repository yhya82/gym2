<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ __('Log in') }} — {{ \App\Models\ApplicationSetting::current()->application_name }}</title>

        <script>
            window.__defaultTheme = @json(\App\Models\ApplicationSetting::current()->default_theme->value);

            (function () {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const dark = stored ? stored === 'dark' : (window.__defaultTheme === 'dark' || (! window.__defaultTheme && prefersDark));
                if (dark) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full bg-gray-50 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
        @php
            $settings = \App\Models\ApplicationSetting::current();
            $logoUrl = \App\Models\ApplicationSetting::urlFor($settings->logo);
            $initial = mb_strtoupper(mb_substr($settings->application_name, 0, 1));
            $features = [
                ['members', __('Members in one list'), __('Registration, renewals and who owes what, always up to date.')],
                ['revenue', __('Every payment recorded'), __('Revenue and balances add up, to the last coin.')],
                ['dashboard', __('Live dashboard'), __('Figures update on every screen as the desk works.')],
                ['users', __('Staff roles'), __('Admins see the money; Managers run the front desk.')],
            ];
        @endphp

        <div class="flex min-h-full flex-col lg:flex-row">
            {{-- Brand panel: near-black with amber accents. On phones it
                 shrinks to a band with the logo and name. --}}
            <div class="flex shrink-0 flex-col border-t-[6px] border-brand-bar bg-brand-ink text-stone-200 lg:w-1/2 lg:justify-between lg:px-14 lg:py-12 xl:w-[55%]">
                <div class="flex items-center gap-3 px-5 py-5 lg:p-0">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="" class="h-10 w-10 shrink-0 object-cover">
                    @else
                        <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center bg-indigo-400 text-lg font-extrabold text-brand-ink">{{ $initial }}</span>
                    @endif
                    <span class="min-w-0">
                        <span class="block truncate text-[17px] font-extrabold text-stone-50">{{ $settings->application_name }}</span>
                        @if ($settings->location)
                            <span class="block truncate text-[13px] text-stone-400">{{ $settings->location }}</span>
                        @endif
                    </span>
                </div>

                <div class="hidden max-w-md lg:block">
                    <p class="border-l-[5px] border-brand-hot pl-4 text-[40px] font-extrabold leading-[1.08] tracking-tight text-stone-50 [text-wrap:balance]">{{ __('Run your gym from one place.') }}</p>
                    <p class="ml-[21px] mt-3.5 text-base text-stone-300">{{ __('Members, memberships, payments and revenue, tracked accurately and updated live.') }}</p>
                    <ul class="mt-8 space-y-4">
                        @foreach ($features as [$icon, $title, $text])
                            <li class="flex items-start gap-3.5">
                                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center bg-indigo-400/15 text-indigo-400">
                                    <x-icon :name="$icon" class="h-[18px] w-[18px]" />
                                </span>
                                <span>
                                    <span class="block font-bold text-stone-50">{{ $title }}</span>
                                    <span class="block text-[13px] text-stone-400">{{ $text }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="hidden text-xs text-stone-400 lg:block">&copy; {{ now()->year }} {{ $settings->application_name }} · {{ __('Staff access only') }}</p>
            </div>

            {{-- The page itself (sign-in form) --}}
            <main class="flex flex-1 items-start justify-center px-5 py-8 lg:items-center lg:py-12">
                <div class="w-full max-w-[420px]">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
