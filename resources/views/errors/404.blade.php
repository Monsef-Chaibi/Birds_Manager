<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Not found') }} · {{ __('Bird Manager') }}</title>
    <style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#E8F5E9;color:#1B5E20;font-family:ui-sans-serif,system-ui,sans-serif}.card{width:min(90%,32rem);box-sizing:border-box;padding:2rem;border-radius:1.5rem;background:#fff;box-shadow:0 12px 35px rgb(27 94 32 / 10%);text-align:center}.icon{margin:0 auto 1rem;display:grid;place-items:center;width:4rem;height:4rem;border-radius:1.25rem;background:#A5D6A7;font-size:1.5rem;font-weight:900}a{display:inline-block;margin-top:1.5rem;padding:.75rem 1rem;border-radius:.75rem;background:#66BB6A;color:#fff;text-decoration:none;font-weight:700}</style>
</head>
<body>
    <main class="card">
        <div class="icon">?</div>
        <h1>{{ __($exception->getMessage() ?: 'Page not found.') }}</h1>
        <p>{{ __('The requested bird or cage profile could not be found, or its QR code has been revoked.') }}</p>
        <a href="{{ route('dashboard') }}">{{ __('Back to dashboard') }}</a>
    </main>
</body>
</html>
