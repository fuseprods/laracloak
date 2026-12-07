<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="theme-{{ auth()->user()?->theme ?? 'light' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laracloak') }}@yield('title_suffix')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-escudo.png') }}">
    @vite(['resources/css/interface.css', 'resources/js/interface.js'])

    @stack('styles')
</head>

<body>
    <a class="skip-main" href="#main-content">{{ __('Skip to content') }}</a>
    @yield('body_content')

    <!-- Global Components (Toasts, etc.) -->
    @if (session('success') || session('error'))
        <div class="toast {{ session('success') ? 'toast-success' : 'toast-error' }} show" id="toast">
            <span>{{ session('success') ? '✅' : '❌' }}</span>
            <div>
                <strong>{{ session('success') ? __('Success') : __('Error') }}</strong>
                <p style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.25rem;">
                    {{ session('success') ?? session('error') }}
                </p>
            </div>
        </div>
        <script>
            setTimeout(() => { document.getElementById('toast').classList.remove('show'); }, 5000);
        </script>
    @endif

    @stack('scripts')
</body>

</html>
