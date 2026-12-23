<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="color-scheme" content="light">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $label }} · {{ $business }}</title>
<style>
  body { margin: 0; font-family: system-ui, sans-serif; color: #1b1640; background: #fafafa; }
  main { max-width: 36rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
  h1 { font-size: 1.4rem; margin: .25rem 0 .5rem; }
  h2 { font-size: 1.05rem; margin: 1.75rem 0 .5rem; }
  p { color: #4b4766; line-height: 1.5; margin: .4rem 0; }
  .now { display: inline-block; padding: .35rem .8rem; border-radius: 999px; background: #1b1640; color: #fff; font-weight: 600; }
  .late { color: #9a3412; font-weight: 600; }
  ol.steps { list-style: none; padding: 0; margin: 1rem 0; }
  ol.steps li { padding: .45rem 0 .45rem 1.9rem; position: relative; color: #6b6785; }
  ol.steps li::before { content: ''; position: absolute; left: .35rem; top: .7rem; width: .7rem; height: .7rem; border-radius: 50%; border: 2px solid #c9c5dd; background: #fff; }
  ol.steps li.done { color: #1b1640; }
  ol.steps li.done::before { background: #16a34a; border-color: #16a34a; }
  ol.steps li.now { color: #1b1640; font-weight: 700; }
  ol.steps li.now::before { background: #1b1640; border-color: #1b1640; }
  .card { background: #fff; border: 1px solid #e5e3ef; border-radius: .75rem; padding: .75rem 1rem; }
  label.line { display: flex; gap: .75rem; align-items: flex-start; padding: .6rem 0; border-bottom: 1px solid #eeecf5; }
  label.line:last-of-type { border-bottom: 0; }
  label.line input { width: 1.4rem; height: 1.4rem; margin-top: .1rem; }
  .amount { margin-left: auto; white-space: nowrap; font-weight: 600; }
  .muted { color: #6b6785; font-size: .875rem; }
  button, .button { display: block; text-align: center; text-decoration: none; font: inherit; font-weight: 600; padding: .9rem 1.2rem; border: 0; border-radius: .6rem; background: #1b1640; color: #fff; cursor: pointer; width: 100%; box-sizing: border-box; margin-top: .75rem; }
  textarea { width: 100%; box-sizing: border-box; font: inherit; padding: .6rem; border: 1px solid #c9c5dd; border-radius: .5rem; min-height: 4.5rem; }
  ul.chat { list-style: none; padding: 0; margin: 0; }
  ul.chat li { margin: .5rem 0; }
  .bubble { display: inline-block; max-width: 85%; padding: .55rem .8rem; border-radius: .8rem; background: #fff; border: 1px solid #e5e3ef; white-space: pre-line; }
  li.mine { text-align: right; }
  li.mine .bubble { background: #ecebf5; text-align: left; }
  [role=status] { background: #dcfce7; color: #14532d; padding: .6rem .8rem; border-radius: .5rem; }
  .status-approved { color: #15803d; } .status-declined { color: #9a3412; text-decoration: line-through; }
</style>
</head>
<body>
@include('platform::public-brand')
<main>
  <p>{{ $business }} · {{ $label }}</p>
  <h1>{{ $subject }}</h1>
  <p><span class="now">{{ $stageNow }}</span></p>
  @if ($readyBy)<p class="{{ $late ? 'late' : '' }}">{{ $late ? __('It was promised for :when — we’re sorry it’s running late; we’ll update you here.', ['when' => $readyBy]) : __('Ready by :when', ['when' => $readyBy]) }}</p>@endif
  @if ($message)<p role="status">{{ $message }}</p>@endif

  <ol class="steps" aria-label="{{ __('Where your job is') }}">
    @foreach ($stages as $s)
      <li class="{{ $s['state'] }}" @if ($s['state'] === 'now') aria-current="step" @endif>{{ $s['label'] }}</li>
    @endforeach
  </ol>

  @if ($canApprove)
    <h2>{{ __('Your quote') }}</h2>
    <form method="post" action="{{ $approveUrl }}" class="card">
      <p class="muted">{{ __('Untick anything you don’t want now, then press Approve.') }}</p>
      @foreach ($items as $i)
        @if ($i['status'] === 'proposed')
          <label class="line"><input type="checkbox" name="approve[]" value="{{ $i['id'] }}" checked> <span>{{ $i['description'] }}@if ($i['quantity'] !== '1') <span class="muted">× {{ $i['quantity'] }}</span>@endif</span><span class="amount">{{ $i['total'] }}</span></label>
        @endif
      @endforeach
      <p><strong>{{ __('Total: :total', ['total' => $quoteTotal]) }}</strong> <span class="muted">{{ __('(before VAT, if the business charges it)') }}</span></p>
      <button type="submit">{{ __('Approve') }}</button>
    </form>
  @elseif ($items !== [])
    <h2>{{ __('The work') }}</h2>
    <div class="card">
      @foreach ($items as $i)
        <p class="status-{{ $i['status'] }}">{{ $i['description'] }} — {{ $i['total'] }}@if ($i['status'] === 'declined') ({{ __('not now') }})@endif</p>
      @endforeach
    </div>
  @endif

  @if ($invoiceLink)
    <a class="button" href="{{ $invoiceLink }}">{{ $paid ? __('See your invoice (paid)') : __('See and pay your invoice') }}</a>
  @endif

  <h2>{{ __('Messages') }}</h2>
  <form method="post" action="{{ $messageUrl }}">
    <label for="text" class="muted">{{ __('Ask a question or tell us something') }}</label>
    <textarea id="text" name="text" maxlength="2000" required></textarea>
    <button type="submit">{{ __('Send') }}</button>
  </form>
  <ul class="chat">
    @foreach ($timeline as $e)
      <li class="{{ $e['mine'] ? 'mine' : '' }}"><span class="muted">{{ $e['who'] }} · {{ $e['at'] }}</span><br><span class="bubble">@if ($e['photo'])<img src="{{ $e['photo'] }}" alt="{{ $e['text'] !== '' ? $e['text'] : __('A photo from :business', ['business' => $business]) }}" style="display:block;max-width:100%;border-radius:.5rem;margin-bottom:.25rem" loading="lazy">@endif{{ $e['text'] }}</span></li>
    @endforeach
  </ul>
  <p class="muted"><a href="{{ $selfUrl }}">{{ __('Refresh') }}</a> · {{ __('Keep this link: it’s how you follow your job.') }}</p>
</main>
</body>
</html>
