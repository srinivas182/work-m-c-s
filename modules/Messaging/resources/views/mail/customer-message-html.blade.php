{{-- Sprint 139: a customer email in the business's own look. Colours only go into styles; the words are escaped. --}}
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $subjectLine }}</title></head>
<body style="margin:0;padding:0;background:#f4f4f5;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#18181b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;padding:24px 12px;">
  <tr><td align="center">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden;">
      <tr><td style="background:{{ $brand['color'] }};color:{{ $brand['on'] }};padding:18px 24px;">
        @if ($brand['logo'])
          <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" height="40" style="height:40px;width:auto;max-width:200px;background:#ffffff;border-radius:6px;padding:3px;vertical-align:middle;">
        @else
          <strong style="font-size:18px;">{{ $brand['name'] }}</strong>
        @endif
      </td></tr>
      <tr><td style="padding:24px;font-size:16px;line-height:1.55;">{!! nl2br(e($body)) !!}</td></tr>
      <tr><td style="padding:0 24px 24px;font-size:13px;color:#71717a;">{{ $brand['name'] }}</td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
