{{-- Stand-alone error page: no database, settings or Vite calls, so it still renders when those are the problem. --}}
@props(['code', 'title', 'text', 'home' => true])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ config('app.name', 'MKS Fashion') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/brand/favicon-64.png') }}">
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#023341;color:#f4efe6;font-family:Inter,Arial,Helvetica,sans-serif;padding:24px;text-align:center}
        .box{max-width:520px}.logo{height:44px;margin-bottom:28px}.code{font:800 clamp(4rem,14vw,7rem)/1 Poppins,Arial,sans-serif;color:#e8590c;margin:0}
        h1{font:700 clamp(1.4rem,3vw,1.9rem)/1.2 Poppins,Arial,sans-serif;margin:12px 0}p{color:#d9d2c5;line-height:1.6;margin:0 0 24px}
        .row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}a.btn{display:inline-block;padding:12px 22px;border-radius:999px;font-weight:700;text-decoration:none}
        .p{background:#e8590c;color:#fff}.o{border:2px solid #f4efe6;color:#f4efe6}a.btn:focus-visible{outline:3px solid #fff;outline-offset:3px}
    </style>
</head>
<body>
    <main class="box">
        <img class="logo" src="{{ asset('assets/img/brand/mks-logo-dark.png') }}" alt="{{ config('app.name', 'MKS Fashion') }}">
        <p class="code" aria-hidden="true">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <div class="row">
            {{ $slot }}
            @if ($home)<a class="btn p" href="{{ url('/') }}">Go to homepage</a>@endif
        </div>
    </main>
</body>
</html>
