{{-- 125.6: the business's own look on the pages its customers open from a link. Colours only go into the style. --}}
@php($wurkBrand = app(\Wurk\Platform\Contracts\PublicBrand::class)->current())
@if ($wurkBrand)
<style>
  .wurk-brandbar { display: flex; align-items: center; gap: .75rem; padding: .85rem 1.25rem; background: {{ $wurkBrand['color'] }}; color: {{ $wurkBrand['on'] }}; font-family: system-ui, sans-serif; }
  .wurk-brandbar img { height: 2.25rem; width: auto; max-width: 9rem; object-fit: contain; border-radius: 6px; background: #fff; padding: 2px; }
  .wurk-brandbar strong { font-size: 1.05rem; }
  body button:not(.secondary):not([class*="link"]) { background: {{ $wurkBrand['color'] }}; border-color: {{ $wurkBrand['color'] }}; color: {{ $wurkBrand['on'] }}; }
  body a { color: inherit; }
  body h1 { color: #14121f; }
</style>
<header class="wurk-brandbar">
  @if ($wurkBrand['logo'])<img src="{{ $wurkBrand['logo'] }}" alt="">@endif
  <strong>{{ $wurkBrand['name'] }}</strong>
</header>
@endif
