<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'Help' }} — WURK Help</title>
<meta name="description" content="{{ $description ?? 'Answers, guides and 30-second videos for running your business on WURK.' }}">
<style>
:root { color-scheme: light dark; --fg: #111; --muted: #555; --bg: #fff; --soft: #f6f5fb; --line: #e5e5e5; --accent: #5b3fd6; --ink: #1d1530; }
@media (prefers-color-scheme: dark) { :root { --fg: #f2f2f2; --muted: #b5b5b5; --bg: #121212; --soft: #1b1a22; --line: #333; --accent: #b9a8ff; --ink: #1d1530; } }
body { margin: 0; font: 16px/1.6 system-ui, sans-serif; color: var(--fg); background: var(--bg); }
.wrap { max-width: 880px; margin: 0 auto; padding: 24px 16px 64px; }
/* 126.5: a proper front door — WURK's colours, the search box up front. */
.top { background: var(--ink); color: #fff; }
.top .wrap { padding: 16px 16px 28px; }
.top a { color: #fff; }
.top .brand { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
.top .mark { display: inline-grid; place-items: center; width: 28px; height: 28px; border-radius: 8px; background: #5b3fd6; font-weight: 700; }
.top .lede { margin: 20px 0 4px; font-size: 1.6rem; font-weight: 600; line-height: 1.25; }
.top form.search { margin: 16px 0 8px; }
.top form.search input { border-color: transparent; padding: 12px 14px; }
.top button { background: #5b3fd6; color: #fff; border-color: #5b3fd6; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; font-size: 14px; }
.chips a { border: 1px solid rgba(255,255,255,.35); border-radius: 999px; padding: 4px 10px; text-decoration: none; }
ul.cards.grid { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); }
ul.cards li { background: var(--bg); }
ul.cards li:hover { border-color: var(--accent); }
.cat { display: flex; gap: 12px; align-items: flex-start; }
.cat .ico { flex: none; display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; background: var(--soft); color: var(--accent); font-weight: 700; }
h2 { font-size: 1.1rem; margin: 28px 0 8px; }
a { color: var(--accent); }
header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
form.search { display: flex; gap: 8px; margin: 16px 0 24px; }
form.search input { flex: 1; min-width: 0; padding: 10px 12px; font: inherit; border: 1px solid var(--line); border-radius: 8px; background: var(--bg); color: var(--fg); }
button { padding: 10px 14px; font: inherit; border: 1px solid var(--line); border-radius: 8px; background: var(--bg); color: var(--fg); cursor: pointer; }
ul.cards { list-style: none; padding: 0; display: grid; gap: 12px; }
ul.cards li { border: 1px solid var(--line); border-radius: 10px; padding: 14px; }
.muted { color: var(--muted); }
video { width: 100%; border-radius: 10px; margin: 12px 0; }
article img { max-width: 100%; }
</style>
</head>
<body>
<div class="top"><div class="wrap">
<header><a class="brand" href="/"><span class="mark" aria-hidden="true">W</span><strong>WURK Help</strong></a><a href="https://{{ config('wurk.domains.app') }}">Go to WURK</a></header>
@hasSection('lede')<p class="lede">@yield('lede')</p>@endif
<form class="search" action="/search" method="get" role="search">
<label for="q" style="position:absolute;left:-9999px">Search help</label>
<input id="q" name="q" type="search" value="{{ $q ?? '' }}" placeholder="Search help, e.g. “add a branch”">
<button type="submit">Search</button>
</form>
@hasSection('chips')<nav class="chips" aria-label="Popular searches">@yield('chips')</nav>@endif
</div></div>
<div class="wrap">
<main>@yield('main')</main>
</div>
</body>
</html>
