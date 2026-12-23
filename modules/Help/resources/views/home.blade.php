@extends('help::layout', ['title' => 'Help'])
@section('lede')How can we help?@endsection
@section('chips')
@foreach (['add a branch', 'take card payments', 'publish my website', 'add my team', 'send a campaign'] as $s)
<a href="/search?q={{ urlencode($s) }}">{{ $s }}</a>
@endforeach
@endsection
@section('main')
<h1 style="position:absolute;left:-9999px">How can we help?</h1>
@if (count($categories) === 0)
<p class="muted">Help articles are on their way.</p>
@else
<h2>Browse by topic</h2>
<ul class="cards grid">
@foreach ($categories as $c)
<li class="cat"><span class="ico" aria-hidden="true">{{ mb_strtoupper(mb_substr($c['name'], 0, 1)) }}</span><span><a href="/c/{{ $c['slug'] }}"><strong>{{ $c['name'] }}</strong></a>@if ($c['summary'])<br><span class="muted">{{ $c['summary'] }}</span>@endif<br><span class="muted">{{ $c['articles'] }} {{ $c['articles'] === 1 ? 'article' : 'articles' }}</span></span></li>
@endforeach
</ul>
@if (count($popular ?? []) > 0)
<h2>Most read</h2>
@include('help::_cards', ['articles' => $popular])
@endif
@endif
@endsection
