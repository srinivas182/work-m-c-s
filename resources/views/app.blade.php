<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"@if (\Wurk\Platform\I18n\Lite::on(request())) data-lite="1"@endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="color-scheme" content="light dark">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/images/app-icon-192.png">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            {{-- Apply the saved or system theme before first paint to avoid a flash. --}}
            (function () {
                try {
                    var saved = localStorage.getItem('wurk-theme');
                    var dark = saved ? saved === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
                } catch (e) {}
            })();
        </script>
        @if (app()->getLocale() !== 'en')
            {{-- This language's translations (24.1), before the app so the first paint is already translated. --}}
            <script src="/i18n/{{ app()->getLocale() }}.{{ \Wurk\Platform\I18n\Locales::version(app()->getLocale()) }}.js" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}"></script>
        @endif
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        {{-- A title from the first byte; each page's own title replaces it (Inertia <Head>). --}}
        <title inertia>{{ isset($meta) ? $meta['title'].' · WURK' : config('app.name', 'WURK') }}</title>
        @isset($meta)
            {{-- Pages that pass their own title and description (131, sign-up): in the first byte, with or without JavaScript. --}}
            <meta name="description" content="{{ $meta['description'] }}" inertia="description">
            <meta property="og:title" content="{{ $meta['title'] }} · WURK" inertia="og:title">
            <meta property="og:description" content="{{ $meta['description'] }}" inertia="og:description">
            <meta property="og:type" content="website" inertia="og:type">
        @endisset
        @isset($seo)
            {{-- Sign-up and sign-in are on app.<root>: connect early, so "Start free" opens faster. --}}
            <link rel="preconnect" href="https://{{ config('wurk.domains.app') }}">
            {{-- The marketing site (28.4): canonical address, structured data and search engines' ownership codes. --}}
            <link rel="canonical" href="{{ $seo['canonical'] }}">
            @if ($seo['jsonLd'])
                <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! $seo['jsonLd'] !!}</script>
            @endif
            @if ($seo['google'])
                <meta name="google-site-verification" content="{{ $seo['google'] }}">
            @endif
            @if ($seo['bing'])
                <meta name="msvalidate.01" content="{{ $seo['bing'] }}">
            @endif
        @endisset
        @inertiaHead
    </head>
    <body class="antialiased">
        @inertia
        {{-- Shown only while the page's script is still loading (the app element is empty until it renders; server-rendered
             pages are never empty), so a slow connection sees WURK at once instead of a blank page. Pure CSS: app.css. --}}
        <div class="wurk-boot" aria-hidden="true"><span class="wurk-boot-mark">W</span></div>
        @php($credit = app(\Wurk\Platform\Contracts\PlatformCredit::class)->get())
        {{-- Not over the full-screen editors (website and template editors): tools, not pages; the credit is on every other one. --}}
        @if ($credit && ! request()->routeIs('tenant.website.editor', 'admin.templates.pages.edit'))
            {{-- The developer credit (Sprint 28.3): WURK's staff set it in Admin → Marketing site; businesses can't change it.
                 Outside the app's root, so every page has it whatever its layout. nofollow on businesses' addresses. --}}
            @php($own = in_array(request()->getHost(), array_map('strval', [config('wurk.domains.root'), config('wurk.domains.app'), config('wurk.domains.admin'), config('wurk.domains.my'), config('wurk.domains.help')]), true))
            {{-- On a phone, the back office's bottom bar is fixed over the foot of the page: room for it, so the link is never hidden. --}}
            <aside aria-label="Credit" data-wurk-credit class="bg-canvas text-fg-muted px-4 pt-3 text-center text-xs {{ request()->getHost() === config('wurk.domains.root') ? 'pb-[max(1rem,env(safe-area-inset-bottom))]' : 'pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-4' }}">
                @if ($credit['url'] !== '')
                    <a href="{{ $credit['url'] }}" rel="{{ $own ? 'noopener' : 'nofollow noopener' }}" target="_blank" class="underline underline-offset-2 hover:no-underline">{{ $credit['text'] }}</a>
                @else
                    {{ $credit['text'] }}
                @endif
            </aside>
        @endif
    </body>
</html>
