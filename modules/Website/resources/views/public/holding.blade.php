{{--
    The paused page (Sprint 66, owner's decision 3 Dec 2026): what a business's website shows while it's on hold (an
    unpaid trial a week after it ended, a suspended or closed business). Only the business's name and logo, in its
    colour, and that the site is temporarily unavailable — no contact details, photos, prices, bookings or shop, so it
    is never a free replacement for the website; and never a word about payment, because visitors are the owner's
    customers. Server-written, no scripts.
--}}
<!doctype html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>{{ $name }}</title>
@if ($favicon)<link rel="icon" href="{{ $favicon }}">@endif
<style>
  :root { --brand: {{ $brand }}; }
  * { box-sizing: border-box; }
  body { margin: 0; min-height: 100vh; display: grid; grid-template-rows: 1fr auto; font: 16px/1.55 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #1b1640; background: #fbfaf7; }
  main { display: grid; place-items: center; padding: 3rem 1.25rem; text-align: center; }
  .box { max-width: 30rem; }
  .logo { display: block; margin: 0 auto 1.25rem; max-height: 72px; max-width: 200px; object-fit: contain; }
  .mark { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 1.25rem; border-radius: 18px; background: var(--brand); color: #fff; font-weight: 800; font-size: 1.75rem; }
  h1 { margin: 0 0 .5rem; font-size: clamp(1.6rem, 5vw, 2.2rem); line-height: 1.15; letter-spacing: -.01em; }
  .bar { width: 3rem; height: 4px; margin: 1.25rem auto; border-radius: 4px; background: var(--brand); }
  p { margin: 0; color: #5a5675; font-size: 1.05rem; }
  footer { padding: 1.5rem; text-align: center; font-size: .8rem; color: #6b6785; }
  footer a { color: inherit; text-underline-offset: 2px; }
</style>
</head>
<body>
<main>
  <div class="box">
    @if ($logo)
      <img class="logo" src="{{ $logo }}" alt="">
    @else
      <span class="mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
    @endif
    <h1>{{ $name }}</h1>
    <div class="bar" aria-hidden="true"></div>
    <p>This website is temporarily unavailable. Please check back soon.</p>
  </div>
</main>
<footer>
  @if ($credit)
    @if ($credit['url'] !== '')<a href="{{ $credit['url'] }}" rel="noopener">{{ $credit['text'] }}</a>@else{{ $credit['text'] }}@endif
  @else
    Made with WURK
  @endif
</footer>
</body>
</html>
