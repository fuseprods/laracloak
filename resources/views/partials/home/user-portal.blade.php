<header class="portal-heading portal-intro">
    <h1 class="screen-title">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
    <p class="screen-subtitle">{{ __('Open the published applications you have access to.') }}</p>
</header>

<div class="portal-toolbar">
    <h2 class="section-title">{{ __('My applications') }}</h2>
    @if ($pages->isNotEmpty())
    <label class="application-search">
        <x-interface-icon name="search" />
        <input type="search" data-application-search aria-label="{{ __('Search applications') }}" placeholder="{{ __('Search applications') }}">
    </label>
    @endif
</div>
<div class="portal-grid">
    @forelse ($pages as $page)
        <a class="portal-card" data-application-card href="{{ route('front.show', $page->slug) }}">
            <div class="portal-card-top">
                <x-interface-icon :name="$page->type === 'dashboard' ? 'chart' : 'form'" :tone="$page->type === 'dashboard' ? 'teal' : 'iris'" />
                <small class="badge">{{ $page->type === 'dashboard' ? __('Dashboard') : __('Form') }}</small>
            </div>
            <h2>{{ $page->config['title'] ?? ucfirst($page->slug) }}</h2>
            @if ($page->config['description'] ?? $page->description)
                <p>{{ $page->config['description'] ?? $page->description }}</p>
            @endif
            <span class="open-link">{{ __('Open') }} <span aria-hidden="true">↗</span></span>
        </a>
    @empty
        <div class="portal-card">
            <h2>{{ __('You currently have no assigned applications.') }}</h2>
            <p>{{ __('Contact an administrator to request access.') }}</p>
        </div>
    @endforelse
</div>
<p class="portal-empty" data-application-empty hidden>{{ __('No matching applications. Try another name.') }}</p>
