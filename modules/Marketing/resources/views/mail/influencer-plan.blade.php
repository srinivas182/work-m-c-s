Hi {{ $name }},

@if ($kind === 'ending')
Your WURK {{ $plan }} plan is paid until {{ $date }}. Renew before then to keep everything it gives you — more businesses at once, the Verified badge and more samples on your profile.

If it isn't renewed, you move to the Free plan (up to {{ $freeLimit }} businesses at once). Nothing is deleted, and the businesses you already work with stay.
@else
Your WURK {{ $plan }} plan ended on {{ $date }}, so you're on the Free plan now (up to {{ $freeLimit }} businesses at once).
@if ($working > $freeLimit)

You work with {{ $working }} businesses. They all carry on, but you can't accept a new one until you renew or end some.
@endif

Renew any time and your plan switches back on at once.
@endif

Renew: {{ $url }}

— WURK
