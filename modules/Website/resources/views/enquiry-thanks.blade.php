<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Request sent — {{ $business }}</title>
<style>
  body { font-family: system-ui, sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 1.5rem; color: #1B1640; background: #fafafa; }
  main { max-width: 28rem; text-align: center; }
  h1 { font-size: 1.6rem; margin: 0 0 .5rem; }
  p { color: #5b5776; line-height: 1.5; }
  a { color: #1B1640; font-weight: 600; }
</style>
</head>
<body>
<main>
  <h1>{{ __('Thank you — your request was sent') }}</h1>
  @if (! empty($job))
    <p>{{ __(':business will look at it and send you a quote to approve. Your job number is :job.', ['business' => $business, 'job' => $job['label']]) }}</p>
    <p><a href="{{ $job['link'] }}" style="display:inline-block;background:#1B1640;color:#fff;padding:.8rem 1.4rem;border-radius:.6rem;text-decoration:none">{{ __('Follow your job') }}</a></p>
    <p>{{ __('We’ve also sent you this link — keep it to approve the quote and see progress.') }}</p>
  @else
  <p>{{ $business }} will get back to you soon.</p>
  @endif
  <p><a href="/">{{ __('Back to the website') }}</a></p>
</main>
</body>
</html>
