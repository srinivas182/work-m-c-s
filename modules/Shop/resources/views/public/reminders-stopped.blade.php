<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Reminders stopped · {{ $business }}</title>
<style>
  body { margin: 0; font-family: system-ui, sans-serif; color: #1b1640; background: #fafafa; }
  main { max-width: 32rem; margin: 0 auto; padding: 3rem 1.25rem; display: grid; gap: 1rem; }
  h1 { font-size: 1.5rem; margin: 0; } p { color: #4b4766; line-height: 1.5; margin: 0; }
  a { color: #1b1640; font-weight: 600; }
</style>
</head>
<body>
@include('platform::public-brand')
<main>
  <p>{{ $business }}</p>
  <h1>{{ __('Done — no more cart reminders') }}</h1>
  <p>{{ __('We won’t remind you about this cart again. Your cart is still there if you change your mind.') }}</p>
  <p><a href="{{ $site }}">{{ __('Back to the shop') }}</a></p>
</main>
</body>
</html>
