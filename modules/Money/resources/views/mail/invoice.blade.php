@if ($quote)
{{ $business }} has sent you quote {{ $number }} for {{ $amount }}, valid until {{ $due }}.

View and accept it here:
{{ $link }}
@else
{{ $business }} has sent you {{ $reminder ? 'a reminder about ' : '' }}invoice {{ $number }} for {{ $amount }}, due {{ $due }}.

View and pay it here:
{{ $link }}
@endif

Thank you.
