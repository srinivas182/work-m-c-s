<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="color-scheme" content="light">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __('Stay in touch') }} · {{ $business }}</title>
<style>
  body { margin: 0; font-family: system-ui, sans-serif; color: #1b1640; background: #fafafa; }
  main { max-width: 28rem; margin: 0 auto; padding: 2rem 1rem; }
  h1 { font-size: 1.5rem; margin: .25rem 0 1rem; }
  p { color: #4b4766; line-height: 1.5; }
  label { display: block; font-weight: 600; margin: 1rem 0 .35rem; }
  input[type=text], input[type=tel], input[type=email] { width: 100%; box-sizing: border-box; font: inherit; padding: .7rem; border: 1px solid #c9c5dd; border-radius: .5rem; }
  .tick { display: flex; gap: .6rem; align-items: flex-start; font-weight: 400; }
  .tick input { width: 1.25rem; height: 1.25rem; margin-top: .15rem; }
  button { font: inherit; font-weight: 600; padding: .9rem 1.2rem; border: 0; border-radius: .6rem; background: #1b1640; color: #fff; cursor: pointer; width: 100%; margin-top: 1.25rem; }
  [role=alert] { background: #fee2e2; color: #7f1d1d; padding: .6rem .8rem; border-radius: .5rem; }
  [role=status] { background: #dcfce7; color: #14532d; padding: .8rem; border-radius: .5rem; }
  .hide { position: absolute; left: -10000px; }
  .hint { font-size: .875rem; color: #6b6785; }
</style>
</head>
<body>
@include('platform::public-brand')
<main>
  <p><a href="/">{{ $business }}</a></p>
  <h1>{{ __('Stay in touch with :business', ['business' => $business]) }}</h1>
  @if ($done)
    <p role="status">{{ __('Thank you — you’ll hear from us about specials and news. Every message has a link to stop them.') }}</p>
  @else
    <p>{{ __('Get our specials and news. We never share your details, and you can stop any time.') }}</p>
    @if ($error)<p role="alert">{{ $error }}</p>@endif
    <form method="post" action="{{ $action }}">
      <label for="name">{{ __('Your name') }}</label>
      <input type="text" id="name" name="name" value="{{ $old['name'] ?? '' }}" autocomplete="name" required maxlength="80">
      <label for="phone">{{ __('Mobile number') }}</label>
      <input type="tel" id="phone" name="phone" value="{{ $old['phone'] ?? '' }}" autocomplete="tel" maxlength="20">
      <label for="email">{{ __('Email') }}</label>
      <input type="email" id="email" name="email" value="{{ $old['email'] ?? '' }}" autocomplete="email" maxlength="120">
      <p class="hint">{{ __('A mobile number or an email — or both.') }}</p>
      <label class="tick"><input type="checkbox" name="agree" value="1" required> {{ __('Yes, :business may send me specials and news.', ['business' => $business]) }}</label>
      <label class="hide" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      <button type="submit">{{ __('Keep me posted') }}</button>
    </form>
  @endif
</main>
</body>
</html>
