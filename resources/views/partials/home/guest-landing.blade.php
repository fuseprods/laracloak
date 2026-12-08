@php
    $repository = 'https://github.com/fuseprods/laracloak';
    $artwork = request()->query('portada') === 'original' ? 'portada-original.webp' : 'portada-escudo.webp';
    $screenshotSuffix = app()->getLocale() === 'en' ? '-en' : '';
    $examples = [
        ['dashboard', 'Operations dashboard', 'See metrics, trends and recent activity.', 'dashboard-screenshot'.$screenshotSuffix.'.png'],
        ['form', 'Incident form', 'Collect information and send it to your automation.', 'form-screenshot'.$screenshotSuffix.'.png'],
    ];
    $features = [
        ['key', 'amber', 'Server-side connections', 'Laracloak manages destination URLs and credentials on the server. Assign access by page, user or group.'],
        ['form', 'iris', 'An interface for your team', 'People see the fields and data they need. Laracloak handles the connection to the service.'],
        ['chart', 'teal', 'Open source to learn from', 'Explore the proxy and dynamic interfaces, read the documentation or contribute to the project.'],
    ];
@endphp

<section class="interface-banner">
    <div class="interface-banner-copy">
        <h1>{{ __('Your workflows, under control.') }}</h1>
        <p>{{ __('Publish forms and dashboards connected to n8n, Make or your own APIs, with user and group access.') }}</p>
        <div class="header-actions">
            <a class="btn btn-primary" href="{{ route('login') }}">{{ __('Login') }} <span aria-hidden="true">→</span></a>
            <a class="btn btn-secondary" href="{{ $repository }}" target="_blank" rel="noopener noreferrer">{{ __('View on GitHub') }} <span aria-hidden="true">↗</span></a>
        </div>
    </div>
    <div class="interface-banner-art" aria-hidden="true"><img src="{{ asset('images/'.$artwork) }}" alt="" fetchpriority="high"></div>
</section>

<section class="interface-section" aria-labelledby="workflow-title">
    <header class="interface-section-heading">
        <h2 id="workflow-title">{{ __('From your team to your automation') }}</h2>
        <p>{{ __('Laracloak checks who can use the page and sends the request from the server.') }}</p>
    </header>
    <ol class="interface-flow">
        <li>
            <x-interface-icon name="form" tone="iris" />
            <div><strong>{{ __('Your team') }}</strong><small>{{ __('Uses a form or dashboard.') }}</small></div>
        </li>
        <li class="flow-middle">
            <img src="{{ asset('images/laracloak-escudo.webp') }}" alt="" width="40" height="40">
            <div><strong>Laracloak</strong><small>{{ __('Controls access and handles the connection.') }}</small></div>
        </li>
        <li>
            <x-interface-icon name="arrow" tone="teal" />
            <div><strong>{{ __('n8n, Make or an API') }}</strong><small>{{ __('Receives the request and returns the result.') }}</small></div>
        </li>
    </ol>
    <div class="interface-features">
        @foreach ($features as [$icon, $tone, $title, $description])
            <article class="interface-feature">
                <x-interface-icon :name="$icon" :tone="$tone" />
                <h3>{{ __($title) }}</h3>
                <p>{{ __($description) }}</p>
            </article>
        @endforeach
    </div>
</section>

<section class="interface-section" aria-labelledby="examples-title">
    <header class="interface-section-heading"><h2 id="examples-title">{{ __('Take a look inside') }}</h2><p>{{ __('Enlarge the screenshots to see examples with fictitious data.') }}</p></header>
    <div class="interface-gallery">
        @foreach ($examples as [$id, $title, $description, $image])
            <article class="landing-example">
                <button type="button" class="landing-screen" data-open-dialog="example-{{ $id }}" aria-haspopup="dialog" aria-label="{{ __('Enlarge :title', ['title' => __($title)]) }}">
                    <img src="{{ asset('img/'.$image) }}" alt="" loading="lazy">
                    <span class="landing-zoom" aria-hidden="true"><x-interface-icon name="search" /> {{ __('Enlarge') }}</span>
                </button>
                <div class="landing-caption">
                    <h3>{{ __($title) }}</h3>
                    <p>{{ __($description) }}</p>
                </div>
            </article>
            <dialog class="interface-dialog wide" id="example-{{ $id }}" aria-labelledby="example-title-{{ $id }}">
                <div class="dialog-heading"><h2 id="example-title-{{ $id }}">{{ __($title) }}</h2><form method="dialog"><button class="btn" aria-label="{{ __('Close') }}">×</button></form></div>
                <img src="{{ asset('img/'.$image) }}" alt="{{ __($title) }}" loading="lazy">
            </dialog>
        @endforeach
    </div>
</section>

<section class="interface-section interface-contribute" aria-labelledby="contribute-title">
    <div><h2 id="contribute-title">{{ __('Explore the code and get involved') }}</h2><p>{{ __('The repository contains the code, documentation and project issues.') }}</p></div>
    <a class="btn btn-primary" href="{{ $repository }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('Join the project on GitHub') }}">
        <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 0a8 8 0 0 0-2.53 15.59c.4.07.55-.17.55-.38v-1.49c-2.23.49-2.7-.95-2.7-.95-.36-.93-.89-1.18-.89-1.18-.73-.5.06-.49.06-.49.81.06 1.24.83 1.24.83.72 1.23 1.88.88 2.34.67.07-.52.28-.88.51-1.08-1.78-.2-3.65-.89-3.65-3.95 0-.88.31-1.59.83-2.15-.08-.2-.36-1.02.08-2.12 0 0 .68-.22 2.2.82A7.65 7.65 0 0 1 8 3.85c.68 0 1.36.09 2 .27 1.52-1.04 2.19-.82 2.19-.82.45 1.1.17 1.92.09 2.12.51.56.83 1.27.83 2.15 0 3.07-1.87 3.75-3.66 3.95.29.25.54.73.54 1.48v2.21c0 .21.14.46.55.38A8 8 0 0 0 8 0Z"/></svg>
        {{ __('Join the project') }}
    </a>
</section>
