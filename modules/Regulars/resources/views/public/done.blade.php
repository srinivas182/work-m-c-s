<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $paid ? __('Thank you') : __('Nearly there') }} · {{ $business }}</title>
@include('regulars::public._style')
</head>
<body>
@include('platform::public-brand')
<main>
  <p>{{ $business }}</p>
  <h1>{{ $paid ? __('Thank you!') : __('Nearly there') }}</h1>
  @foreach ($lines as $line)<p>{{ $line }}</p>@endforeach
</main>
</body>
</html>
