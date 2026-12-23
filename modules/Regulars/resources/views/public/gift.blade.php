<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __('Gift voucher') }} · {{ $business }}</title>
@include('regulars::public._style')
</head>
<body>
@include('platform::public-brand')
<main>
  <p>{{ $business }}</p>
  <h1>{{ __('Give a gift voucher') }}</h1>
  @if ($problem)<p class="problem" role="alert">{{ $problem }}</p>@endif
  @if ($off ?? false)
    <p><a href="/">{{ __('Back to :business', ['business' => $business]) }}</a></p>
  @else
  <form method="post" action="{{ $action }}">
    <fieldset>
      <legend>{{ __('Amount') }}</legend>
      <div class="stars">
        @foreach ($amounts as $i => $cents)
          <label><input type="radio" name="amount" value="{{ intdiv($cents, 100) }}" @checked($i === 1) required><span>R{{ number_format($cents / 100, 0, '.', ',') }}</span></label>
        @endforeach
      </div>
    </fieldset>
    <label class="block" for="recipient_name">{{ __('Who is it for? (optional)') }}</label>
    <input id="recipient_name" name="recipient_name" maxlength="120">
    <label class="block" for="message">{{ __('A message (optional)') }}</label>
    <textarea id="message" name="message" maxlength="300"></textarea>
    <label class="block" for="buyer_name">{{ __('Your name') }}</label>
    <input id="buyer_name" name="buyer_name" maxlength="120" required autocomplete="name">
    <label class="block" for="buyer_email">{{ __('Your email') }}</label>
    <input id="buyer_email" name="buyer_email" type="email" maxlength="190" autocomplete="email">
    <label class="block" for="buyer_phone">{{ __('Or your cellphone') }}</label>
    <input id="buyer_phone" name="buyer_phone" inputmode="tel" maxlength="15" autocomplete="tel">
    <p class="hint">{{ __('We send the voucher code to you. It’s valid for 3 years and can be used in parts.') }}</p>
    <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
    <button type="submit">{{ __('Pay and get the voucher') }}</button>
  </form>
  @endif
</main>
</body>
</html>
