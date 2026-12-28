{{-- Sprint 140: a car or shop-window sticker (A4 landscape) — the name, a big number and the QR, readable from a distance. --}}
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: 'DejaVu Sans', sans-serif; }
  .sheet { position: absolute; left: 8mm; top: 8mm; width: 281mm; height: 194mm; background: {{ $primary }}; color: {{ $on }}; border-radius: 8mm; }
  .left { position: absolute; left: 14mm; top: 16mm; width: 160mm; }
  .logo { max-height: 22mm; max-width: 90mm; background: #fff; border-radius: 3mm; padding: 2mm; margin-bottom: 6mm; }
  .name { font-size: 34pt; font-weight: bold; margin: 0 0 6mm; line-height: 1.05; }
  .hook { font-size: 17pt; margin: 0 0 10mm; line-height: 1.2; }
  .number { font-size: 40pt; font-weight: bold; margin: 0; letter-spacing: 0.5pt; }
  .label { font-size: 13pt; margin: 0 0 2mm; }
  .qrbox { position: absolute; right: 14mm; top: 30mm; width: 92mm; background: #fff; border-radius: 5mm; padding: 6mm; text-align: center; color: #111; }
  .qr { width: 80mm; height: 80mm; }
  .call { font-size: 15pt; font-weight: bold; margin: 3mm 0 1mm; }
  .addr { font-size: 10pt; color: #444; margin: 0; }
</style>
</head>
<body>
<div class="sheet">
  <div class="left">
    @if ($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif
    <p class="name">{{ $business }}</p>
    @if ($hook !== '')<p class="hook">{{ $hook }}</p>@endif
    @php($number = $whatsapp !== '' ? $whatsapp : $phone)
    @if ($number !== '')
      <p class="label">{{ $whatsapp !== '' ? 'WhatsApp or call' : 'Call' }}</p>
      <p class="number">{{ $number }}</p>
    @endif
  </div>
  <div class="qrbox">
    <img class="qr" src="{{ $qr }}" alt="QR code">
    <p class="call">{{ $call }}</p>
    <p class="addr">{{ $address }}</p>
  </div>
</div>
</body>
</html>
