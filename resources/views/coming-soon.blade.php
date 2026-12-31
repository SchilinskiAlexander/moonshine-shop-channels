{{-- „Bald verfügbar“ für Besucher eines noch nicht freigegebenen Shops (503, noindex).
     Eigenständig, ohne das Shop-Layout; veröffentlichbar über das Tag moonshine-shop-channels-views. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('moonshine-shop-channels::shop.coming_soon.title', ['shop' => $channel->label]) }} · {{ config('app.name') }}</title>
    <style nonce="{{ shop_csp_nonce() }}">
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; color: #1f2937; background: #f9fafb; }
        main { max-width: 32rem; padding: 2rem; text-align: center; }
        h1 { font-size: 1.75rem; margin: 0 0 .75rem; }
        p { line-height: 1.6; margin: 0 0 1rem; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <main>
        <p>{{ config('app.name') }}</p>
        <h1>{{ __('moonshine-shop-channels::shop.coming_soon.title', ['shop' => $channel->label]) }}</h1>
        <p>{{ __('moonshine-shop-channels::shop.coming_soon.text') }}</p>
        <p><a href="{{ url('/') }}">{{ __('moonshine-shop-channels::shop.coming_soon.home') }}</a></p>
    </main>
</body>
</html>
