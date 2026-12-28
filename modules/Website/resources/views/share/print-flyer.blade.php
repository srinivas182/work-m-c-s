{{-- Sprint 140: an A5 flyer — the home page's hook, up to four services with prices, how to reach the business and the QR. --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #111; }
  .top { background: {{ $primary }}; color: {{ $on }}; padding: 12mm 12mm 10mm; }
  .logo { max-height: 14mm; max-width: 60mm; background: #fff; border-radius: 2mm; padding: 1.5mm; margin-bottom: 5mm; }
  .business { font-size: 11pt; font-weight: bold; margin: 0 0 3mm; letter-spacing: 0.5pt; }
  .hook { font-size: 22pt; font-weight: bold; line-height: 1.12; margin: 0 0 4mm; }
  .pitch { font-size: 10pt; line-height: 1.4; margin: 0; }
  .mid { padding: 8mm 12mm 0; }
  table { width: 100%; border-collapse: collapse; }
  td { font-size: 11pt; padding: 2.6mm 0; border-bottom: 0.3mm solid #e5e5e5; }
  td.price { text-align: right; font-weight: bold; white-space: nowrap; }
  .foot { position: absolute; left: 12mm; right: 12mm; bottom: 12mm; }
  .qr { width: 38mm; height: 38mm; }
  .foot td { border: 0; padding: 0; vertical-align: bottom; }
  .call { font-size: 14pt; font-weight: bold; margin: 0 0 3mm; color: {{ $primary }}; }
  .line { font-size: 9.5pt; margin: 0 0 1.4mm; color: #333; }
</style>
</head>
<body>
<div class="top">
  @if ($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif
  <p class="business">{{ $business }}</p>
  <p class="hook">{{ $hook !== '' ? $hook : $call }}</p>
  @if ($pitch !== '')<p class="pitch">{{ $pitch }}</p>@endif
</div>
@if (count($services) > 0)
<div class="mid">
  <table>
    @foreach ($services as $s)
      <tr><td>{{ $s['name'] }}</td><td class="price">{{ $s['price'] }}</td></tr>
    @endforeach
  </table>
</div>
@endif
<div class="foot">
  <table><tr>
    <td>
      <p class="call">{{ $call }}</p>
      @if ($phone !== '')<p class="line">Tel {{ $phone }}</p>@endif
      @if ($whatsapp !== '' && $whatsapp !== $phone)<p class="line">WhatsApp {{ $whatsapp }}</p>@endif
      @if ($street !== '')<p class="line">{{ $street }}</p>@endif
      <p class="line">{{ $address }}</p>
    </td>
    <td style="text-align: right; width: 40mm;"><img class="qr" src="{{ $qr }}" alt="QR code"></td>
  </tr></table>
</div>
</body>
</html>
