@php
    $status = $exception->getStatusCode();
    $locale = app()->getLocale();

    // Errors before the web session starts can still use the browser's locale.
    if (! request()->hasSession()) {
        $locale = request()->getPreferredLanguage(array_values(array_unique([$locale, 'en', 'es']))) ?? $locale;
    }

    $copy = __("errors.$status", [], $locale);
    if (!is_array($copy)) {
        $copy = __($status >= 500 ? 'errors.5xx' : 'errors.4xx', [], $locale);
    }

    // Read a theme only from an already authenticated user. Server errors need no guard or session.
    $theme = $status < 500 && app()->resolved('auth') && auth()->hasUser()
        ? auth()->user()->theme
        : 'dark';
    $theme = in_array($theme, ['light', 'glass'], true) ? $theme : 'dark';
    $appName = config('app.name', 'Laracloak');
    $showLogin = $status === 401 || $status === 419;
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', $locale) }}" class="theme-{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $status }} · {{ $copy['title'] }} | {{ $appName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-escudo.png') }}">
    @include('errors.styles')
    @if ($status === 404)
        <script src="{{ asset('js/error-parallax.js') }}" defer></script>
    @endif
</head>
<body>
    <div @class(['error-page', 'error-page--parallax' => $status === 404])>
        <div class="error-scene" aria-hidden="true">
            @if ($status === 404)
                <div class="error-parallax" data-error-parallax>
                    <div class="error-parallax-backdrop">
                        <img src="{{ asset('images/error-observatory.webp') }}" alt="" width="1672" height="941" fetchpriority="high">
                    </div>
                    <div class="error-parallax-plane error-parallax-halo"></div>
                    <div class="error-parallax-plane error-parallax-cloak">
                        <img src="{{ asset('images/error-cloak.webp') }}" alt="" width="1200" height="800">
                    </div>
                    <div class="error-parallax-plane error-parallax-motes"></div>
                </div>
            @else
                <img class="error-scene-art" src="{{ asset('images/invisibility-cloak.webp') }}" alt="" width="1672" height="941" fetchpriority="high">
            @endif
        </div>

        <header class="error-header">
            <a class="error-brand" href="{{ url('/') }}">
                <img src="{{ asset('images/laracloak-escudo.webp') }}" alt="" width="32" height="32">
                <span>{{ $appName }}</span>
            </a>
        </header>

        <main class="error-main" aria-labelledby="error-title">
            <div class="error-copy">
                <p class="error-status">{{ $status }}</p>
                <h1 id="error-title">{{ $copy['title'] }}</h1>
                <p class="error-description">{{ $copy['description'] }}</p>
                <a class="error-action" href="{{ url($showLogin ? '/login' : '/') }}">
                    {{ __($showLogin ? 'errors.sign_in' : 'errors.home', [], $locale) }}
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </main>
    </div>
</body>
</html>
