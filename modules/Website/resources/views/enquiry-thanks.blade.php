{{--
    After a website form (122.7): in the business's own colour, logo and name — not a plain grey page — worded for what
    was sent (a booking request or a quote request), with what happens next. Server-written, no scripts.
--}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>{{ $booking ? __('Booking request sent') : __('Request sent') }} — {{ $business }}</title>
@if (! empty($favicon))<link rel="icon" href="{{ $favicon }}">@endif
<style>
  :root { --brand: {{ $brand ?? '#1b1640' }}; }
  * { box-sizing: border-box; }
  body { margin: 0; min-height: 100vh; display: grid; grid-template-rows: auto 1fr auto; font: 16px/1.55 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #1b1640; background: #f7f6f2; }
  header { display: flex; align-items: center; gap: .75rem; padding: 1rem 1.25rem; background: #fff; border-bottom: 1px solid #ebe8e0; }
  header a { display: flex; align-items: center; gap: .65rem; color: inherit; text-decoration: none; font-weight: 700; font-size: 1.05rem; }
  header img { max-height: 36px; max-width: 150px; object-fit: contain; }
  .mark { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; background: var(--brand); color: #fff; font-weight: 800; }
  main { display: grid; place-items: center; padding: 2.5rem 1.25rem 3rem; }
  .card { width: 100%; max-width: 30rem; background: #fff; border-radius: 20px; padding: 2rem 1.5rem; text-align: center; box-shadow: 0 20px 50px -25px rgba(27,22,64,.35); border: 1px solid #ebe8e0; }
  .tick { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 1.25rem; border-radius: 50%; background: var(--brand); color: #fff; }
  h1 { margin: 0 0 .5rem; font-size: clamp(1.5rem, 5vw, 1.9rem); line-height: 1.2; letter-spacing: -.01em; }
  p { margin: .5rem 0 0; color: #5a5675; }
  .ref { display: inline-block; margin-top: 1rem; padding: .35rem .8rem; border-radius: 999px; background: #f3f1ea; font-weight: 600; color: #1b1640; font-size: .95rem; }
  ol { text-align: left; margin: 1.5rem 0 0; padding: 0; list-style: none; display: grid; gap: .75rem; }
  ol li { display: grid; grid-template-columns: 1.75rem 1fr; gap: .6rem; color: #3f3b5a; }
  ol li span { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 50%; background: #f3f1ea; font-weight: 700; font-size: .85rem; color: #1b1640; }
  .actions { display: grid; gap: .75rem; margin-top: 1.75rem; }
  .btn { display: block; padding: .9rem 1.2rem; border-radius: 12px; background: var(--brand); color: #fff; font-weight: 700; text-decoration: none; }
  .link { color: #1b1640; font-weight: 600; text-underline-offset: 3px; }
  footer { padding: 1.25rem; text-align: center; font-size: .8rem; color: #6b6785; }
  footer a { color: inherit; text-underline-offset: 2px; }
</style>
</head>
<body>
<header>
  <a href="/">
    @if (! empty($logo))
      <img src="{{ $logo }}" alt="">
    @else
      <span class="mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($business, 0, 1)) }}</span>
    @endif
    <span>{{ $business }}</span>
  </a>
</header>
<main>
  <div class="card">
    <div class="tick" aria-hidden="true">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
    </div>
    <h1>
      @if ($booking)
        {{ ! empty($first) ? __('Thanks, :name — your booking request is in', ['name' => $first]) : __('Your booking request is in') }}
      @else
        {{ ! empty($first) ? __('Thanks, :name — your request was sent', ['name' => $first]) : __('Thank you — your request was sent') }}
      @endif
    </h1>
    @if ($booking)
      <p>{{ __(':business will confirm your time with you shortly.', ['business' => $business]) }}</p>
    @elseif (! empty($job))
      <p>{{ __(':business will look at it and send you a quote to approve.', ['business' => $business]) }}</p>
    @else
      <p>{{ __(':business will get back to you soon.', ['business' => $business]) }}</p>
    @endif
    @if (! empty($job))
      <span class="ref">{{ __('Reference: :job', ['job' => $job['label']]) }}</span>
    @endif
    <ol>
      @if ($booking)
        <li><span>1</span><div>{{ __(':business checks the day and time you asked for.', ['business' => $business]) }}</div></li>
        <li><span>2</span><div>{{ __('You get a message to confirm — or another time that works.') }}</div></li>
        <li><span>3</span><div>{{ ! empty($job) ? __('Follow it any time with your link, and see when it’s done.') : __('That’s it — see you then.') }}</div></li>
      @else
        <li><span>1</span><div>{{ __(':business looks at what you need.', ['business' => $business]) }}</div></li>
        <li><span>2</span><div>{{ ! empty($job) ? __('You get a quote to approve — nothing happens until you say yes.') : __('They reply by phone, WhatsApp or email.') }}</div></li>
        @if (! empty($job))<li><span>3</span><div>{{ __('Follow progress with your link.') }}</div></li>@endif
      @endif
    </ol>
    <div class="actions">
      @if (! empty($job))
        <a class="btn" href="{{ $job['link'] }}">{{ $booking ? __('Follow your booking') : __('Follow your job') }}</a>
        <p style="margin:0;font-size:.9rem">{{ __('We’ve also sent you this link — keep it.') }}</p>
      @endif
      <a class="link" href="/">{{ __('Back to the website') }}</a>
    </div>
  </div>
</main>
<footer>
  @if (! empty($credit))
    @if ($credit['url'] !== '')<a href="{{ $credit['url'] }}" rel="noopener">{{ $credit['text'] }}</a>@else{{ $credit['text'] }}@endif
  @endif
</footer>
</body>
</html>
