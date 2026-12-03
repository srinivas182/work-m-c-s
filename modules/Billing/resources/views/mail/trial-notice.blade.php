@if ($kind === 'last_day')
Your free trial of WURK for {{ $business }} ends today.

To carry on, pay {{ $amount }} (VAT included) for {{ $package }} — add a card or set up a debit order and it happens by itself every time.

If you don't, your back office opens only Billing from tomorrow. Your website stays as it is for a week; after that it's paused, and customers who visit can't book, order or find your contact details.
@elseif ($kind === 'held')
Your free trial ended a week ago, so the website for {{ $business }} is now paused. Customers who visit see only your name and "temporarily unavailable" — they can't book, order or find your number. Nothing has been deleted.

The longer it stays paused, the more likely Google is to drop it from search results.

Pay {{ $amount }} (VAT included) for {{ $package }} and everything switches back on at once, exactly as you left it.

If it isn't paid by {{ $date }}, the business closes.
@else
{{ $business }} is now closed because the free trial wasn't followed by a payment. Your website stays paused.

Everything is kept until {{ $date }}: pay for a period before then to open it again as you left it, or download all your data from Billing.
@endif

{{ $billingUrl }}
