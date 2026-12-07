Payment received with thanks.

Business: {{ $business }}
Paid by: {{ $payer }}
{{ $method === 'eft' ? 'Paid by bank transfer, reference' : 'Receipt' }}: {{ $receiptNumber }}
Amount: {{ $total }} (includes VAT of {{ $vat }})
For: {{ $purpose === 'credits' ? 'WURK Credits' : 'WURK subscription' }}

Your tax invoice will follow by email.
