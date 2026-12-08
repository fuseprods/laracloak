@php
    $editing = isset($dashboard);
    $admin = auth()->user()->role === 'admin';
    $selectedCategories = array_map('strval', old('categories', $editing ? $dashboard->categories->modelKeys() : []));
    $refresh = (int) old('refresh_rate', $dashboard->refresh_rate ?? 60);
    $intervals = [0 => __('Off'), 5 => '5 s', 10 => '10 s', 30 => '30 s', 60 => '1 min', 300 => '5 min', 900 => '15 min', 1800 => '30 min', 3600 => '1 h'];
    $intervals[$refresh] ??= $refresh.' s';
@endphp

@push('styles')
    @vite('resources/css/panel/page-builder.css')
@endpush
@push('scripts')
    <script>
        @include('panel.pages.partials.page-builder-translations')
    </script>
    @vite('resources/js/panel/page-editor.js')
@endpush

<a href="{{ route('panel.dashboards.index') }}" class="editor-back">{{ __('Dashboards') }} <span aria-hidden="true">/</span> {{ $editing ? __('Edit') : __('Create') }}</a>
<div class="header">
    <div>
        <h1>{{ $editing ? ($dashboard->config['title'] ?? $dashboard->slug) : __('Create Data Dashboard') }}</h1>
        @if ($editing)
            <p class="screen-subtitle">/front/{{ $dashboard->slug }}</p>
        @endif
    </div>
    <button class="btn btn-primary" type="submit" form="dashboard-editor">{{ $editing ? __('Update Dashboard') : __('Create Data Dashboard') }}</button>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form class="dashboard-editor" id="dashboard-editor" method="POST"
    data-page-editor="dashboard"
    action="{{ $editing ? route('panel.dashboards.update', $dashboard) : route('panel.dashboards.store') }}"
    data-test-url="{{ route('panel.pages.test') }}"
    data-test-failed="{{ __('Connection test failed.') }}"
    data-testing="{{ __('Connecting to upstream...') }}"
    data-invalid-json="{{ __('Enter a JSON object with a list of widgets.') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <section class="section-block dashboard-connection" aria-labelledby="dashboard-connection-title">
        <div class="dashboard-section-heading">
            <div><h2 id="dashboard-connection-title">{{ __('Test Connection') }}</h2><p>{{ __('Run a test to map the returned fields onto your dashboard.') }}</p></div>
        </div>
        <div class="dashboard-connection-fields">
            <div class="form-group">
                <label for="upstream_method">{{ __('Method') }}</label>
                <select id="upstream_method" name="upstream_method" required>
                    @foreach (['GET', 'POST'] as $method)
                        <option @selected(old('upstream_method', $dashboard->upstream_method ?? 'GET') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="destination_url">{{ __('Source URL') }}</label>
                <input type="url" id="destination_url" name="destination_url" value="{{ old('destination_url', $dashboard->destination_url ?? '') }}" placeholder="https://api.example.com/status" required>
            </div>
            <button type="button" class="btn btn-primary" data-test-connection>{{ __('Run Test Call') }}</button>
        </div>
        <details @if (old('credential_id', $dashboard->credential_id ?? null) || $errors->has('credential_id')) open @endif>
            <summary>{{ __('Connection settings') }}</summary>
            <div class="interface-fields">
                <div class="form-group">
                    <label for="credential_id">{{ __('Credential (Optional)') }}</label>
                    <select id="credential_id" name="credential_id">
                        <option value="">{{ __('-- No Authentication --') }}</option>
                        @foreach ($credentials as $credential)
                            <option value="{{ $credential->id }}" @selected(old('credential_id', $dashboard->credential_id ?? null) == $credential->id)>{{ $credential->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="refresh_rate">{{ __('Auto Refresh') }}</label>
                    <select id="refresh_rate" name="refresh_rate">
                        @foreach ($intervals as $value => $label)
                            <option value="{{ $value }}" @selected($refresh === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="response_filters">{{ __('Response Key Filters (Optional)') }}</label>
                    <input type="text" id="response_filters" name="response_filters" value="{{ old('response_filters', implode(', ', $dashboard->response_filters ?? [])) }}" placeholder="stats, series">
                </div>
            </div>
        </details>
        <p data-test-status role="status" hidden></p>
    </section>

    <section aria-label="{{ __('Dashboard Widgets') }}">
        <div class="dashboard-section-heading editor-switch">
            <h2>{{ __('Dashboard Widgets') }}</h2>
            <button type="button" class="btn btn-sm" data-toggle-dashboard-json aria-pressed="false" aria-controls="dashboard-json">{{ __('Advanced (JSON)') }}</button>
        </div>
        <div id="visual-builder-container"></div>
        <div id="dashboard-json" class="section-block" hidden>
            <label for="config">{{ __('Dashboard configuration JSON') }}</label>
            <textarea name="config" id="config" rows="14" spellcheck="false">{{ old('config', json_encode($dashboard->config ?? ['widgets' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
            <p data-json-status role="alert" hidden></p>
        </div>
    </section>

    <section class="section-block dashboard-publication" aria-labelledby="dashboard-publication-title">
        <h2 id="dashboard-publication-title">{{ __('Publication') }}</h2>
        <div class="interface-fields">
            <div class="form-group">
                <label for="slug">{{ __('URL Slug') }}</label>
                <input type="text" name="slug" id="slug" value="{{ old('slug', $dashboard->slug ?? '') }}" required>
            </div>
            @if ($admin)
                <div class="form-group">
                    <label for="category-select">{{ __('Organization') }}</label>
                    <select name="categories[]" id="category-select" multiple>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(in_array((string) $category->id, $selectedCategories, true))>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
        <input type="hidden" name="is_published" value="0">
        <label class="interface-check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $dashboard->is_published ?? false))>{{ __('Publish this dashboard') }}</label>
        <p class="screen-subtitle">{{ __('If unchecked, the page stays unpublished. Users with editing permission can manage it in the panel.') }}</p>
    </section>

    @if ($admin && $editing)
        @include('panel.pages.partials.permissions', ['object' => $dashboard])
    @endif
</form>
