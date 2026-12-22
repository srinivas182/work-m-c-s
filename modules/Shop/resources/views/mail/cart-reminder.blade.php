Hi{{ $name !== '' ? ' '.$name : '' }},

You left {{ $item }} in your cart at {{ $business }}.
@if ($code)

Here's {{ $percent }}% off to finish your order: use the code {{ $code }} (it's already in the link, and works for 3 days).
@endif

Pick up where you left off: {{ $link }}

{{ $business }}

You asked us to remind you about your cart. Don't want these? Stop them here: {{ $stop }}
