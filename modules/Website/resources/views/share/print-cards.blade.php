{{-- Sprint 140: ten business cards (85 × 55 mm) on A4, with light cut lines. Colours only go into styles. --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #111; }
  .card { position: absolute; width: 85mm; height: 55mm; border: 0.2mm dashed #bbb; overflow: hidden; }
  .bar { position: absolute; left: 0; top: 0; width: 5mm; height: 55mm; background: {{ $primary }}; }
  .body { position: absolute; left: 10mm; top: 7mm; width: 46mm; }
  .logo { max-height: 11mm; max-width: 40mm; margin-bottom: 2mm; }
  .name { font-size: 11pt; font-weight: bold; margin: 0 0 2.5mm; color: {{ $primary }}; }
  .line { font-size: 7.4pt; margin: 0 0 1.1mm; color: #333; }
  .qr { position: absolute; right: 5mm; top: 13mm; width: 25mm; height: 25mm; }
  .scan { position: absolute; right: 4mm; top: 39mm; width: 27mm; text-align: center; font-size: 6.5pt; color: #555; }
</style>
</head>
<body>
@for ($i = 0; $i < 10; $i++)
  <div class="card" style="left: {{ 20 + ($i % 2) * 85 }}mm; top: {{ 11 + intdiv($i, 2) * 55 }}mm;">
    <div class="bar"></div>
    <div class="body">
      @if ($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif
      <p class="name">{{ $business }}</p>
      @if ($phone !== '')<p class="line">Tel {{ $phone }}</p>@endif
      @if ($whatsapp !== '' && $whatsapp !== $phone)<p class="line">WhatsApp {{ $whatsapp }}</p>@endif
      @if ($email !== '')<p class="line">{{ $email }}</p>@endif
      <p class="line">{{ $address }}</p>
    </div>
    <img class="qr" src="{{ $qr }}" alt="QR code">
    <p class="scan">{{ $call }}</p>
  </div>
@endfor
</body>
</html>
