@php
    $rand = fn ($c) => 'R'.number_format(intdiv((int) $c, 100), 0, '.', ' ');
@endphp
@if ($withdrawn)
{{ $snapshot['business'] ?? '' }} has withdrawn its consent for request {{ $reference }}.

Please delete the details WURK sent you for this request, as the Protection of Personal Information Act requires, and don't contact them about it again.
@else
Hello {{ $partner }},

{{ $snapshot['business'] ?? '' }} would like to talk about funding. They agreed to share these figures from their WURK records with you only.

Reference: {{ $reference }}
Amount: {{ $rand($amountCents) }}
For: {{ $purpose }}

Contact: {{ $snapshot['owner']['name'] ?? '' }} · {{ $snapshot['owner']['phone'] ?? '' }} · {{ $snapshot['owner']['email'] ?? '' }}
Type of business: {{ $snapshot['trade'] ?? 'not given' }}
On WURK for: {{ $snapshot['months_on_wurk'] ?? 0 }} months
Average monthly takings: {{ $rand($snapshot['average_cents'] ?? 0) }}@if (($snapshot['trend_pct'] ?? null) !== null) ({{ $snapshot['trend_pct'] > 0 ? '+' : '' }}{{ $snapshot['trend_pct'] }}% over the period)@endif

Takings by month (recorded in WURK, after refunds):
@foreach (($snapshot['monthly'] ?? []) as $m)
- {{ $m['month'] }}: {{ $rand($m['cents']) }}
@endforeach

Reviews: {{ $snapshot['reviews'] ?? 0 }}@if (($snapshot['rating'] ?? null) !== null), {{ $snapshot['rating'] }} stars on average @endif


Please let WURK know at {{ config('wurk.support_email') }} when you've contacted them, and the outcome, quoting the reference.
@endif
