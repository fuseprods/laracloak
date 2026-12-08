@extends('panel.layout')

@section('content')
    @php
        $admin = auth()->user()->role === 'admin';
        $publicationTotal = $stats['publication_total'];
        $publicationPublished = $stats['publication_published'];
        $drafts = $publicationTotal - $publicationPublished;
        $publicationPercent = $publicationTotal ? (int) round($publicationPublished / $publicationTotal * 100) : 0;
        $metrics = [
            [__('Forms'), $stats['editable_forms'], trans_choice(':count published', $stats['published_forms']), 'form', 'iris'],
            [__('Dashboards'), $stats['editable_dashboards'], trans_choice(':count published', $stats['published_dashboards']), 'chart', 'teal'],
            [$admin ? __('Credentials') : __('My Credentials'), $stats['credentials'], trans_choice(':count active', $stats['active_credentials']), 'key', 'amber'],
            $admin
                ? [__('Users'), $stats['users'], trans_choice(':count work groups', $stats['groups']), 'users', 'blue']
                : [__('Drafts'), $drafts, __('Pending publication'), 'folder', 'blue'],
        ];
    @endphp
    <p class="interface-breadcrumb">{{ __('Panel') }} <span aria-hidden="true">/</span> {{ __('Overview') }}</p>
    <div class="overview-hero">
        <section class="overview-welcome">
            <h1 class="screen-title">{{ __('Overview') }}</h1>
            <p>{{ __('Manage forms, dashboards and access from your workspace.') }}</p>
            <div class="header-actions">
                <a class="btn btn-primary" href="{{ route('panel.forms.create') }}">
                    <span aria-hidden="true">＋</span> {{ __('Create Form') }}
                </a>
                <a class="btn" href="{{ route('panel.dashboards.create') }}">{{ __('Create Dashboard') }}</a>
            </div>
        </section>
        <section class="publication-card" aria-labelledby="publication-heading">
            <h2 id="publication-heading">{{ __('Publication status') }}</h2>
            <div class="publication-metric">
                <strong>{{ $publicationPublished }}</strong>
                <span>{{ __('of :total pages published', ['total' => $publicationTotal]) }}</span>
            </div>
            <div class="publication-progress" role="progressbar" aria-label="{{ __('Published pages') }}"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $publicationPercent }}">
                <span style="width: {{ $publicationPercent }}%"></span>
            </div>
            <p>{{ trans_choice(':count drafts', $drafts) }} · {{ $publicationPercent }} %</p>
        </section>
    </div>

    <section class="overview-grid" aria-label="{{ __('Indicators') }}">
        @foreach ($metrics as [$label, $value, $description, $icon, $tone])
            <article class="card">
                <x-interface-icon :name="$icon" :tone="$tone" />
                <h2>{{ $label }}</h2>
                <strong>{{ $value }}</strong>
                <p class="metric-meta">{{ $description }}</p>
            </article>
        @endforeach
    </section>

    <div class="overview-details">
        <section class="card overview-list-card">
            <header class="overview-card-heading">
                <h2 class="section-title">{{ __('Recent pages') }}</h2>
                <p>{{ __('Content you can edit.') }}</p>
            </header>
            <ul class="recent-pages">
                @forelse ($stats['recent_pages'] as $page)
                    <li>
                        <x-interface-icon :name="$page->type === 'dashboard' ? 'chart' : 'form'"
                            :tone="$page->type === 'dashboard' ? 'teal' : 'iris'" />
                        <div>
                            <a href="{{ route($page->type === 'dashboard' ? 'panel.dashboards.edit' : 'panel.forms.edit', $page) }}">
                                {{ $page->config['title'] ?? $page->slug }}
                            </a>
                            <small>{{ $page->updated_at?->diffForHumans() }}</small>
                        </div>
                        <span class="badge {{ $page->is_published ? 'badge-published' : 'badge-draft' }}">
                            {{ $page->is_published ? __('Published') : __('Draft') }}
                        </span>
                    </li>
                @empty
                    <li class="text-muted">{{ __('No pages yet.') }}</li>
                @endforelse
            </ul>
        </section>

        @if ($admin)
            <section class="card overview-list-card">
                <header class="overview-card-heading">
                    <h2 class="section-title">{{ __('Recent activity') }}</h2>
                    <p>{{ __('Administrative changes.') }}</p>
                </header>
                <ul class="recent-pages activity-list">
                    @forelse ($stats['recent_logs'] as $log)
                        <li>
                            <x-interface-icon name="users" tone="blue" />
                            <div>
                                <strong>{{ $log->user?->name ?? __('System') }}</strong>
                                <small>{{ $log->action }}</small>
                                <details>
                                    <summary>{{ __('Details') }}</summary>
                                    <small>{{ __('Target') }} · {{ $log->target_type }} #{{ $log->target_id }}</small>
                                    <small>{{ __('IP Address') }} · {{ $log->ip_address }}</small>
                                </details>
                            </div>
                            <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->diffForHumans() }}</time>
                        </li>
                    @empty
                        <li class="text-muted">{{ __('No recent activity.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
@endsection
