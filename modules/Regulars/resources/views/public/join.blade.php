<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $plan->name }} · {{ $business }}</title>
@include('regulars::public._style')
</head>
<body>
@include('platform::public-brand')
<main>
  <p>{{ $business }}</p>
  <h1>{{ $plan->name }}</h1>
  <p><strong>R{{ number_format($plan->price_cents / 100, $plan->price_cents % 100 ? 2 : 0, '.', ',') }}</strong>
    {{ $plan->kind === 'pack' ? __(':n sessions, to use within :d days', ['n' => $plan->sessions, 'd' => $plan->valid_days]) : __('a month').($plan->sessions ? ' · '.__(':n sessions a month', ['n' => $plan->sessions]) : '') }}</p>
  @if ($plan->description)<p>{{ $plan->description }}</p>@endif
  @if ($problem)<p class="problem" role="alert">{{ $problem }}</p>@endif
  <form method="post" action="{{ $action }}">
    <label class="block" for="name">{{ __('Your name') }}</label>
    <input id="name" name="name" maxlength="120" required autocomplete="name">
    <label class="block" for="phone">{{ __('Cellphone') }}</label>
    <input id="phone" name="phone" inputmode="tel" maxlength="15" required autocomplete="tel">
    <label class="block" for="email">{{ __('Email (optional)') }}</label>
    <input id="email" name="email" type="email" maxlength="190" autocomplete="email">
    @if ($plan->kind === 'membership')<p class="hint">{{ __('Each month we send you a link to pay a few days before. No debit order; stop any time.') }}</p>@endif
    <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
    <button type="submit">{{ __('Pay and join') }}</button>
  </form>
</main>
</body>
</html>
