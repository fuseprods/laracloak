@extends('layouts.base')

@section('title_suffix', ' · '. __('Dashboard'))

@if (request()->routeIs('panel.forms.create', 'panel.forms.edit', 'panel.dashboards.create', 'panel.dashboards.edit', 'panel.groups.edit', 'panel.categories.edit', 'panel.users.permissions'))
    @push('styles')
        @vite('resources/js/panel/tom-select.js')
    @endpush
@endif

@section('body_content')
    @php
        $staff = in_array(auth()->user()->role, ['admin', 'editor'], true);
        $admin = auth()->user()->role === 'admin';
        $sections = [
            'Workspace' => $staff ? [
                ['panel.index', 'panel.index', 'Overview', 'grid'],
                ['panel.forms.index', 'panel.forms.*', 'Forms', 'form'],
                ['panel.dashboards.index', 'panel.dashboards.*', 'Dashboards', 'chart'],
            ] : [],
            'Administration' => $admin ? [
                ['panel.users', 'panel.users*', 'Users', 'users'],
                ['panel.groups.index', 'panel.groups.*', 'User Groups', 'group'],
                ['panel.categories.index', 'panel.categories.*', 'Categories', 'folder'],
            ] : [],
            'Integrations' => auth()->user()->can('viewAny', \App\Models\Credential::class) ? [
                ['panel.credentials.index', 'panel.credentials.*', $admin ? 'Credentials' : 'My Credentials', 'key'],
            ] : [],
        ];
    @endphp
    <div class="staff-shell">
        <header class="panel-header">
            <button type="button" class="btn btn-icon panel-menu" data-panel-menu aria-controls="panel-navigation" aria-expanded="false" aria-label="{{ __('Menu') }}">
                <x-interface-icon name="menu" />
            </button>
            <button type="button" class="btn panel-search-trigger" data-open-search aria-label="{{ __('Search screens') }}" aria-keyshortcuts="Control+K Meta+K">
                <x-interface-icon name="search" />
                <span class="panel-search-label">{{ __('Search screens') }}</span>
                <kbd aria-hidden="true">Ctrl K</kbd>
            </button>
            <div class="header-actions">
                <x-interface-languages />
                <a href="{{ route('profile.show') }}" class="staff-avatar" aria-label="{{ __('My Profile') }}">{{ mb_substr(auth()->user()->name, 0, 1) }}</a>
            </div>
        </header>

        <aside class="sidebar" id="panel-navigation" data-panel-navigation>
            <x-interface-brand />
            <nav aria-label="{{ __('Main navigation') }}">
                @foreach ($sections as $section => $links)
                    @if (count($links))
                        <div class="nav-group-heading">{{ __($section) }}</div>
                        @foreach ($links as [$route, $pattern, $label, $icon])
                            <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                                <x-interface-icon :name="$icon" /> {{ __($label) }}
                            </a>
                        @endforeach
                    @endif
                @endforeach
            </nav>
            <nav class="sidebar-account" aria-label="{{ __('Account') }}">
                <a class="nav-link" href="{{ url('/') }}"><x-interface-icon name="arrow" /> {{ __('Back to Portal') }}</a>
                <a class="nav-link" href="{{ route('profile.show') }}"><x-interface-icon name="users" /> {{ __('My Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link"><x-interface-icon name="logout" /> {{ __('Logout') }}</button>
                </form>
            </nav>
        </aside>
        <button type="button" class="navigation-scrim" data-close-navigation aria-label="{{ __('Close menu') }}" tabindex="-1"></button>

        <main class="main-content" id="main-content" tabindex="-1">
            @yield('content')
        </main>

        <dialog class="panel-search" data-navigation-search aria-labelledby="search-screens-title">
            <div class="dialog-heading">
                <h2 id="search-screens-title">{{ __('Search screens') }}</h2>
                <form method="dialog"><button class="btn" aria-label="{{ __('Close') }}">×</button></form>
            </div>
            <input type="search" aria-label="{{ __('Search screens') }}" autofocus>
            <ul>
                @foreach ($sections as $links)
                    @foreach ($links as [$route, , $label])
                        <li><a href="{{ route($route) }}">{{ __($label) }}</a></li>
                    @endforeach
                @endforeach
                <li><a href="{{ route('profile.show') }}">{{ __('My Profile') }}</a></li>
                <li><a href="{{ url('/') }}">{{ __('Back to Portal') }}</a></li>
            </ul>
            <p data-search-empty hidden>{{ __('No matching screens.') }}</p>
        </dialog>
    </div>
@endsection
