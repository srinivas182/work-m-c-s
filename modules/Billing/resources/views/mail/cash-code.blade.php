@if ($method === 'eft')
A bank transfer (EFT) of {{ $amount }} from {{ $business }} (bank reference {{ $receipt }}) is waiting for your approval.

Your approval code: {{ $code }}

It is valid for 15 minutes. Only give it to the colleague who recorded the payment once you've seen the money in WURK's bank account.
@else
A cash payment of {{ $amount }} from {{ $business }} (receipt {{ $receipt }}) is waiting for your approval.

Your approval code: {{ $code }}

It is valid for 15 minutes. Only give it to the colleague who recorded the payment if you agree the money was received.
@endif
