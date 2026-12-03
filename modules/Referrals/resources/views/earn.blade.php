{{-- "Earn with us" (Sprint 68): apply to promote a business. Server-written, no scripts. --}}
<!doctype html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Earn with {{ $business }}</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; font: 16px/1.55 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #1b1640; background: #fbfaf7; }
  main { max-width: 34rem; margin: 0 auto; padding: 2.5rem 1.25rem 3rem; }
  h1 { font-size: 1.9rem; line-height: 1.15; margin: 0 0 .5rem; }
  .lead { color: #5a5675; margin: 0 0 1.5rem; }
  .terms { background: #fff; border: 1px solid #ebe7e0; border-radius: 16px; padding: 1rem 1.25rem; margin: 0 0 1.5rem; }
  .terms li { margin: .25rem 0; }
  label { display: block; font-weight: 600; font-size: .95rem; margin: 1rem 0 .35rem; }
  input, textarea { width: 100%; font: inherit; padding: .7rem .85rem; border: 1px solid #cfc9dc; border-radius: 12px; background: #fff; color: inherit; }
  textarea { min-height: 6rem; }
  .hint { color: #6b6785; font-size: .85rem; margin-top: .25rem; }
  .err { color: #b42318; font-size: .9rem; margin-top: .3rem; }
  .check { display: flex; gap: .6rem; align-items: flex-start; font-weight: 400; }
  .check input { width: 1.25rem; height: 1.25rem; margin-top: .2rem; }
  button { margin-top: 1.5rem; min-height: 3rem; padding: 0 1.6rem; border: 0; border-radius: 999px; background: #1b1640; color: #fff; font: 700 1rem system-ui, sans-serif; cursor: pointer; }
  button:focus-visible, input:focus-visible, textarea:focus-visible { outline: 3px solid #6d4aff; outline-offset: 2px; }
  .hp { position: absolute; left: -9999px; }
  a { color: #1b1640; font-weight: 600; }
</style>
</head>
<body>
<main>
@if ($state === 'thanks')
  <h1>Thank you — your application was sent</h1>
  <p class="lead">{{ $business }} will look at it and let you know. Once you're approved, you get your own link and code to share, and you can see what you earn in your account.</p>
  <p><a href="/">Back to the website</a></p>
@elseif ($state === 'closed')
  <h1>{{ $business }} isn't taking new partners right now</h1>
  <p class="lead">Check back later, or ask {{ $business }} directly — they can add you as a partner themselves.</p>
  <p><a href="/">Back to the website</a></p>
@else
  <h1>Earn with {{ $business }}</h1>
  <p class="lead">Recommend {{ $business }} to your followers, clients or community, and earn when the people you send become customers.</p>
  <ul class="terms">
    @if ($rate)<li>You earn <strong>{{ $rate }}</strong> of what the customers you bring spend.</li>@endif
    @if ($fixed)<li>Plus <strong>{{ $fixed }}</strong> for each new customer you bring.</li>@endif
    <li>Earnings are paid only on real sales, once {{ $business }}'s refund period has passed.</li>
    <li>Paid posts must be marked as adverts (#ad), as the Advertising Regulatory Board requires.</li>
  </ul>
  <form method="post" action="/earn" novalidate>
    <div class="hp" aria-hidden="true"><label for="website">Leave this empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <label for="name">Your name</label>
    <input id="name" name="name" autocomplete="name" value="{{ $old['name'] ?? '' }}" required>
    @foreach ($errors['name'] ?? [] as $e)<p class="err">{{ $e }}</p>@endforeach
    <label for="phone">Mobile number</label>
    <input id="phone" name="phone" inputmode="tel" autocomplete="tel" value="{{ $old['phone'] ?? '' }}">
    @foreach ($errors['phone'] ?? [] as $e)<p class="err">{{ $e }}</p>@endforeach
    <label for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="email" value="{{ $old['email'] ?? '' }}">
    @foreach ($errors['email'] ?? [] as $e)<p class="err">{{ $e }}</p>@endforeach
    <label for="about">About you, and how you'd promote {{ $business }}</label>
    <textarea id="about" name="about" maxlength="600" required>{{ $old['about'] ?? '' }}</textarea>
    @foreach ($errors['about'] ?? [] as $e)<p class="err">{{ $e }}</p>@endforeach
    <label for="where">Where (Instagram, TikTok, WhatsApp status, your salon…)</label>
    <input id="where" name="where" value="{{ $old['where'] ?? '' }}">
    <label for="links">Links to your pages</label>
    <input id="links" name="links" value="{{ $old['links'] ?? '' }}">
    <p class="hint">Starting with https://, separated by spaces.</p>
    <label class="check"><input type="checkbox" name="consent" value="1" @checked(! empty($old['consent']))> I agree that {{ $business }} may contact me about promoting them, and to mark paid posts as adverts.</label>
    @foreach ($errors['consent'] ?? [] as $e)<p class="err">{{ $e }}</p>@endforeach
    <button type="submit">Apply</button>
  </form>
@endif
</main>
</body>
</html>
