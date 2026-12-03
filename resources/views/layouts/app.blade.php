<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' · ' : '' }}{{ \App\Models\ApplicationSetting::current()->application_name }}</title>

        {{-- Theme (per device, falling back to Settings › Appearance) and
             the collapsed sidebar, applied before first paint. --}}
        @include('layouts.partials.theme-script')

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans antialiased bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100">
        {{-- x-data makes this an Alpine root. Alpine only initialises
             directives inside one, and the sidebar/topnav controls (collapse,
             theme toggle, mobile menu) have no x-data of their own — so on a
             full page load or reload they used to stay dead until a
             wire:navigate happened to re-initialise the page. --}}
        <div class="flex h-full" x-data>
            @include('layouts.sidebar')

            <div class="flex-1 flex flex-col min-w-0">
                @include('layouts.topnav')

                {{-- relative: visually hidden (sr-only) elements anywhere in a
                     page are positioned inside this scroll area, so they can't
                     stretch the window and scroll the whole layout. --}}
                <main class="relative flex-1 overflow-y-auto">
                    @if (session('status'))
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                            <div class="rounded-md bg-green-50 dark:bg-green-500/10 border border-green-200 dark:border-green-500/20 px-4 py-3 text-sm text-green-800 dark:text-green-300">
                                {{ session('status') }}
                            </div>
                        </div>
                    @endif

                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                        {{ $slot }}
                    </div>
                </main>

                {{-- One password box for the whole app: opened from the account
                     menu, profiles and the Users list (open-change-password). --}}
                <livewire:change-password-modal />
            </div>
        </div>
    </body>
</html>
