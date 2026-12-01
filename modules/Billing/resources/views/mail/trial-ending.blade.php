Your free trial of WURK for {{ $business }} ends on {{ $date }}.

@if ($card)
On {{ $date }} we'll charge {{ $amount }} (VAT included) for {{ $package }} to your {{ $card }}, and everything carries on as it is.
@else
To carry on after {{ $date }}, pay {{ $amount }} (VAT included) for {{ $package }} — add a card or set up a debit order and it happens by itself.
@endif

Want a different package, or to stop? Change or cancel before {{ $date }} and you pay nothing:
{{ $billingUrl }}
