{{-- Branded email layout: table-based with inline styles so it renders in Gmail / Outlook / phone mail apps. --}}
@props(['preheader' => null, 'storeName' => 'MKS Fashion', 'subject' => null])
@php $c = setting('store.contact', []); @endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject ?? $storeName }}</title>
</head>
<body style="margin:0;padding:0;background:#f4efe6;font-family:Arial,Helvetica,sans-serif;color:#1b1d1f;">
    @if ($preheader)<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $preheader }}</div>@endif
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4efe6;">
        <tr><td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;">
                <tr><td style="background:#023341;padding:20px 28px;">
                    <a href="{{ route('home') }}" style="text-decoration:none;"><img src="{{ asset('assets/img/brand/mks-logo-dark.png') }}" alt="{{ $storeName }}" height="40" style="display:block;height:40px;border:0;"></a>
                </td></tr>
                <tr><td style="padding:28px;font-size:15px;line-height:1.55;">
                    {{ $slot }}
                </td></tr>
                <tr><td style="padding:18px 28px;background:#faf7f1;font-size:12px;line-height:1.5;color:#5b6166;">
                    <strong style="color:#023341;">{{ $storeName }}</strong> — {{ setting('store.tagline', 'Your Design. Your Style. We Print It.') }}<br>
                    @php $line = collect([$c['phone'] ?? null, $c['email'] ?? null, $c['address'] ?? null])->filter()->implode(' · '); @endphp
                    @if ($line){{ $line }}<br>@endif
                    <a href="{{ route('home') }}" style="color:#e8590c;">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}</a>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
