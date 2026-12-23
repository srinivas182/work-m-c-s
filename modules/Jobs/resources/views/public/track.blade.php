<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="color-scheme" content="light">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __('Track my job') }} · {{ $business }}</title>
<style>
  body { margin: 0; font-family: system-ui, sans-serif; color: #1b1640; background: #fafafa; }
  main { max-width: 28rem; margin: 0 auto; padding: 2rem 1rem; }
  h1 { font-size: 1.5rem; margin: .25rem 0 1rem; }
  p { color: #4b4766; line-height: 1.5; }
  label { display: block; font-weight: 600; margin: 1rem 0 .35rem; }
  input { width: 100%; box-sizing: border-box; font: inherit; padding: .7rem; border: 1px solid #c9c5dd; border-radius: .5rem; }
  button { font: inherit; font-weight: 600; padding: .9rem 1.2rem; border: 0; border-radius: .6rem; background: #1b1640; color: #fff; cursor: pointer; width: 100%; margin-top: 1.25rem; }
  [role=alert] { background: #fee2e2; color: #7f1d1d; padding: .6rem .8rem; border-radius: .5rem; }
  .hint { font-size: .875rem; color: #6b6785; }
</style>
</head>
<body>
@include('platform::public-brand')
<main>
  <p><a href="/">{{ $business }}</a></p>
  <h1>{{ __('Track my job') }}</h1>
  <p>{{ __('Your job number is in every message we send you (like JOB-0012). The link in those messages opens your job straight away.') }}</p>
  @if ($error)<p role="alert">{{ $error }}</p>@endif
  <form method="post" action="{{ $action }}">
    <label for="number">{{ __('Job number') }}</label>
    <input id="number" name="number" value="{{ $number }}" placeholder="JOB-0012" autocomplete="off" required>
    <label for="check">{{ __('Last 4 digits of your phone number, or the registration') }}</label>
    <input id="check" name="check" autocomplete="off" required>
    <p class="hint">{{ __('So only you can see your job.') }}</p>
    <button type="submit">{{ __('Show my job') }}</button>
  </form>
</main>
</body>
</html>
