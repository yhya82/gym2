{{-- Applied before first paint so there's no flash of the wrong theme.

     Order: this device's own choice (localStorage "theme", set by the moon
     button / account menu) > the gym's default (Settings › Appearance) >
     the OS preference.

     When an Admin saves the theme with "also switch devices that picked
     their own", theme_forced_at changes; a browser that hasn't seen that
     value yet drops its own choice once and remembers it has
     (themeForcedSeen), so people can switch again afterwards.

     resources/js/app.js repeats this after wire:navigate swaps. --}}
@php($themeSettings = \App\Models\ApplicationSetting::current())
<script>
    window.__defaultTheme = @json($themeSettings->default_theme->value);
    window.__themeForcedAt = @json($themeSettings->theme_forced_at?->getTimestamp());

    (function () {
        const forced = window.__themeForcedAt;
        if (forced && localStorage.getItem('themeForcedSeen') !== String(forced)) {
            localStorage.removeItem('theme');
            localStorage.setItem('themeForcedSeen', String(forced));
        }

        const stored = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const dark = stored ? stored === 'dark' : (window.__defaultTheme === 'dark' || (! window.__defaultTheme && prefersDark));
        if (dark) {
            document.documentElement.classList.add('dark');
        }

        // The sidebar must be drawn collapsed from the first frame, not
        // expanded and then shrunk once Alpine boots.
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    })();
</script>
