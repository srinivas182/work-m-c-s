<!doctype html>
@php($lite = \Wurk\Platform\I18n\Lite::on(request()))
<html lang="en-ZA" data-currency="{{ json_encode(\Wurk\Platform\Money\Money::business()->toArray()) }}"@if ($lite) data-lite="1"@endif>
<head>
@if (!empty($demo))
<meta name="robots" content="noindex, nofollow">
@endif
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
@if ($description)
<meta name="description" content="{{ $description }}">
@endif
@unless ($lite) {{-- lite mode (24.4): no web fonts, so nothing to preload --}}
@foreach ($preloads as $font)
<link rel="preload" href="{{ $font }}" as="font" type="font/woff2" crossorigin>
@endforeach
@endunless
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($description)
<meta property="og:description" content="{{ $description }}">
@endif
@if ($image)
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="summary_large_image">
@endif
@if ($favicon)
<link rel="icon" href="{{ $favicon }}">
@endif
@if ($jsonLd)
<script type="application/ld+json">{!! $jsonLd !!}</script>
@endif
<link rel="stylesheet" href="{{ $stylesheet }}">
@if ($lite)
<style>[data-lite] *{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif!important}[data-lite] img{content-visibility:auto}</style>
@endif
@if ($islands)
<script type="module" src="{{ $islands }}"></script>
@endif
@if ($chat && $chatScript)
<script type="module" src="{{ $chatScript }}"></script>
@endif
</head>
<body style="margin:0">
@if (!empty($demo))
<div role="note" style="background:#111827;color:#fff;font:14px/1.4 system-ui,sans-serif;padding:8px 16px;text-align:center">Demo site made by a WURK agent for {{ $siteName }} — not a live business. Payments and messages are switched off.@if (!empty($claim)) <a href="{{ $claim }}" style="color:#fff;font-weight:600;text-decoration:underline;margin-left:8px">Make it yours</a>@endif</div>
@endif
{!! $body !!}
@if (!empty($credit))
{{-- The developer credit (Sprint 28.3): set by WURK, not part of the owner's page. nofollow: one link on every business site would look like a link scheme to Google. --}}
<p data-wurk-credit style="margin:0;padding:12px 88px 16px 16px;text-align:center;font:12px/1.5 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#4b5563;background:#fff">@if ($credit['url'] !== '')<a href="{{ $credit['url'] }}" rel="nofollow noopener" target="_blank" style="color:inherit;text-decoration:underline">{{ $credit['text'] }}</a>@else{{ $credit['text'] }}@endif</p>
@endif
@if (empty($demo))
{{-- Sprint 130: anyone can tell WURK about a fake or harmful website. Drawn here, outside the owner's content, so it can't be edited away. --}}
<p data-wurk-report style="margin:0;padding:{{ empty($credit) ? '12px' : '0' }} 88px 16px 16px;text-align:center;font:12px/1.5 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#4b5563;background:#fff"><a href="https://{{ config('wurk.domains.root') }}/report-abuse?site={{ rawurlencode(request()->getHost()) }}" rel="nofollow noopener" style="color:inherit;text-decoration:underline">Report this website</a></p>
@endif
@if ($whatsapp)
{{-- WhatsApp's darker green: white on it meets the 3:1 contrast graphics need (the bright green doesn't). --}}
<a href="https://wa.me/{{ $whatsapp }}{{ !empty($whatsappText) ? '?text='.rawurlencode($whatsappText) : '' }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" title="Chat on WhatsApp"
   style="position:fixed;right:16px;bottom:max(16px,env(safe-area-inset-bottom));z-index:50;display:grid;place-items:center;width:56px;height:56px;border-radius:9999px;background:#128C7E;color:#fff;box-shadow:0 4px 14px rgba(0,0,0,.25)">
<svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2 0-.1-.2-.2-.4-.3Z"/></svg>
</a>
@endif
@if ($chat)
{{-- The website chat: the panel loads only when this is first tapped. Above the WhatsApp button when there is one. --}}
<button type="button" data-chat-open aria-haspopup="dialog" aria-label="Chat with us" title="Chat with us"
   style="position:fixed;right:16px;bottom:calc(max(16px,env(safe-area-inset-bottom)) + {{ $whatsapp ? '68px' : '0px' }});z-index:50;display:grid;place-items:center;width:56px;height:56px;border:0;border-radius:9999px;background:#1f2937;color:#fff;box-shadow:0 4px 14px rgba(0,0,0,.25);cursor:pointer">
<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
</button>
@endif
</body>
</html>
