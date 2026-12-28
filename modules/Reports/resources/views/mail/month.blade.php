{{ $report['headline'] }}

@if (count($report['brought']) > 0)
What WURK brought you in {{ $report['month'] }}:
@foreach ($report['brought'] as $b)
- {{ $b }}
@endforeach

@endif
@if (count($report['numbers']) > 0)
Your numbers:
@foreach ($report['numbers'] as $n)
- {{ $n['label'] }}: {{ $n['value'] }}@if ($n['change'] !== null) ({{ $n['change'] >= 0 ? '+' : '' }}{{ round($n['change']) }}%)@endif

@endforeach

@endif
@if (count($report['highlights']) > 0)
Worth knowing:
@foreach ($report['highlights'] as $h)
- {{ $h }}
@endforeach

@endif
Do this next month:
@foreach ($report['next'] as $i => $t)
{{ $i + 1 }}. {{ $t['title'] }} — {{ $t['detail'] }}@if ($t['url']) {{ $t['url'] }}@endif

@endforeach

The whole month: {{ $link }}

You can stop this email on the Reports page.
WURK
