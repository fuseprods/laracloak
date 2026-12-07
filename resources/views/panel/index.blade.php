@extends('panel.layout')

@section('content')
    @php
        $publicationTotal = $stats['publication_total'] ?? 0;
        $publicationPublished = $stats['publication_published'] ?? 0;
        $publicationPercent = $publicationTotal ? (int) round($publicationPublished / $publicationTotal * 100) : 0;
    @endphp
    <div class="overview-hero">
    <section class="overview-welcome">
        <h1 class="screen-title">{{ __('Overview') }}</h1>
        <p>{{ __('Manage forms, dashboards and access from your workspace.') }}</p>
        <div class="header-actions">
            <a class="btn btn-primary" href="{{ route('panel.forms.create') }}"><span aria-hidden="true">＋</span> {{ __('Create Form') }}</a>
            <a class="btn" href="{{ route('panel.dashboards.create') }}">{{ __('Create Dashboard') }}</a>
        </div>
    </section>
    <section class="publication-card" aria-labelledby="publication-heading">
        <h2 id="publication-heading">{{ __('Publication status') }}</h2>
        <div class="publication-metric"><strong>{{ $publicationPublished }}</strong><span>{{ __('of :total pages published', ['total' => $publicationTotal]) }}</span></div>
        <div class="publication-progress" role="progressbar" aria-label="{{ __('Published pages') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $publicationPercent }}"><span style="width: {{ $publicationPercent }}%"></span></div>
        <p>{{ __(':count drafts', ['count' => $publicationTotal - $publicationPublished]) }} · {{ $publicationPercent }} %</p>
    </section>
    </div>

    @php
        $metrics = [
            ['groups', 'Total Groups', 'group', 'blue'],
            ['categories', 'Categories', 'folder', 'amber'],
            ['forms', 'Forms', 'form', 'iris'],
            ['dashboards', 'Dashboards', 'chart', 'teal'],
            ['users', 'User Count', 'users', 'blue'],
        ];
    @endphp
    <div class="portal-grid overview-grid">
        @foreach ($metrics as [$key, $label, $icon, $tone])
            <article class="card">
                <x-interface-icon :name="$icon" :tone="$tone" />
                <h2>{{ __($label) }}</h2>
                <strong>{{ $stats[$key] }}</strong>
            </article>
        @endforeach
    </div>

    <div class="overview-details">
    <section class="card">
        <h2 class="section-title">{{ __('Recent pages') }}</h2>
        <p class="screen-subtitle">{{ __('Content you can edit.') }}</p>
        <ul class="recent-pages">
            @forelse ($stats['recent_pages'] ?? [] as $page)
                <li>
                    <x-interface-icon :name="$page->type === 'dashboard' ? 'chart' : 'form'" :tone="$page->type === 'dashboard' ? 'teal' : 'iris'" />
                    <div><a href="{{ route($page->type === 'dashboard' ? 'panel.dashboards.edit' : 'panel.forms.edit', $page) }}">{{ $page->config['title'] ?? $page->slug }}</a><small>{{ $page->updated_at?->diffForHumans() }}</small></div>
                    <span class="badge {{ $page->is_published ? 'badge-published' : 'badge-draft' }}">{{ $page->is_published ? __('Published') : __('Draft') }}</span>
                </li>
            @empty
                <li class="text-muted">{{ __('No pages yet.') }}</li>
            @endforelse
        </ul>
    </section>
    @if (auth()->user()->role === 'admin')
    <!-- Recent Activity -->
    <div class="card">
        <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">{{ __('Recent Audit Logs') }}</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('User') }}</th>
                        <th>{{ __('Action') }}</th>
                        <th>{{ __('Target') }}</th>
                        <th>{{ __('IP Address') }}</th>
                        <th>{{ __('Time') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stats['recent_logs'] as $log)
                        <tr>
                            <td>
                                @if($log->user)
                                    {{ $log->user->name }}
                                @else
                                    <span style="color: var(--text-muted);">{{ __('System') }}</span>
                                @endif
                            </td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->target_type }} #{{ $log->target_id }}</td>
                            <td>{{ $log->ip_address }}</td>
                            <td>{{ $log->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
    </div>
@endsection
