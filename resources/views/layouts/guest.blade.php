@extends('layouts.base')

@section('body_content')
    <header class="panel-header public-header">
        <x-interface-brand />
        <div class="header-actions">
            <x-interface-languages />
            @auth
                @if (in_array(auth()->user()->role, ['admin', 'editor'], true))
                    <a href="{{ route('panel.index') }}" class="btn btn-primary">{{ __('Go to Panel') }}</a>
                @endif
                <a href="{{ route('profile.show') }}" class="btn">{{ __('My Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn">{{ __('Logout') }}</button>
                </form>
            @elseif (! request()->routeIs('login'))
                <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Login') }}</a>
            @endauth
        </div>
    </header>
    <main id="main-content" class="public-main" tabindex="-1">
        @yield('content')
    </main>
    <footer class="public-footer">
        <p>{{ __('© 2026 Laracloak. All rights reserved.') }}</p>
        @if (auth()->guest() && request()->is('/'))
            <a href="https://github.com/fuseprods/laracloak/blob/main/LICENSE" target="_blank" rel="noopener noreferrer">
                {{ __('Application code · MIT license') }} <span aria-hidden="true">↗</span>
            </a>
        @endif
    </footer>
@endsection
