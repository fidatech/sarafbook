@php
    try { $loc = app()->getLocale(); } catch (\Throwable) { $loc = 'fa'; }
    $rtl = in_array($loc, ['fa', 'ps'], true);
    $home = url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ $loc }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>{{ $code }} · {{ $title }}</title>
    {{-- No build files here: this page must show even when everything else is broken. --}}
    <style>
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; background: #F1F5F7; color: #14242B; font-family: Vazirmatn, system-ui, 'Segoe UI', Tahoma, sans-serif; padding: 20px; box-sizing: border-box; }
        .box { background: #fff; border: 1px solid #E3EAED; border-radius: 16px; padding: 34px 28px; max-width: 440px; width: 100%; text-align: center; box-shadow: 0 4px 18px rgba(18,28,45,.06); box-sizing: border-box; }
        .code { font-size: 54px; font-weight: 800; color: #0E4A5C; line-height: 1; letter-spacing: -1px; }
        h1 { font-size: 20px; margin: 14px 0 8px; } p { color: #56656B; font-size: 14.5px; line-height: 1.8; margin: 0 0 22px; }
        .row { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        a, button { display: inline-flex; align-items: center; height: 44px; padding: 0 18px; border-radius: 12px; font: inherit; font-weight: 700; font-size: 14px; text-decoration: none; cursor: pointer; }
        .primary { background: #0E4A5C; color: #fff; border: 0; } .ghost { background: #fff; color: #14242B; border: 1px solid #DCE4E8; }
        a:focus-visible, button:focus-visible { outline: 2px solid #0E4A5C; outline-offset: 2px; }
    </style>
</head>
<body>
<main class="box" role="alert">
    <div class="code" dir="ltr">{{ $code }}</div>
    <h1>{{ $title }}</h1>
    <p>{{ $text }}</p>
    <div class="row">
        @if ($reload ?? false)<button type="button" class="primary" onclick="location.reload()">{{ __('Try again') }}</button>@endif
        <a href="{{ $home }}" class="{{ ($reload ?? false) ? 'ghost' : 'primary' }}">{{ __('Go to the home page') }}</a>
        <button type="button" class="ghost" onclick="history.back()">{{ __('Back') }}</button>
    </div>
</main>
</body>
</html>
