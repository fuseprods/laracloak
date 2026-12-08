@php
    $editing = isset($form);
    $admin = auth()->user()->role === 'admin';
    $selectedCategories = array_map('strval', old('categories', $editing ? $form->categories->modelKeys() : []));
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

<a href="{{ route('panel.forms.index') }}" class="editor-back">{{ __('Forms') }} <span aria-hidden="true">/</span> {{ $editing ? __('Edit') : __('Create') }}</a>
<div class="header">
    <div><h1>{{ $editing ? ($form->config['title'] ?? $form->slug) : __('Create Form') }}</h1>
    @if ($editing)<p class="screen-subtitle">/front/{{ $form->slug }}</p>@endif</div>
    <div class="header-actions">
        @if ($editing && $form->is_published)
            <a class="btn" href="{{ route('front.show', $form->slug) }}">{{ __('Preview') }}</a>
        @endif
        <button class="btn btn-primary" type="submit" form="form-editor">{{ $editing ? __('Update Form') : __('Create Form') }}</button>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form class="dashboard-editor" id="form-editor" method="POST"
    action="{{ $editing ? route('panel.forms.update', $form) : route('panel.forms.store') }}"
    data-page-editor="form" data-test-url="{{ route('panel.pages.test') }}"
    data-test-failed="{{ __('Connection test failed.') }}" data-testing="{{ __('Connecting to upstream...') }}"
    data-invalid-json="{{ __('Enter a JSON object with a list of fields.') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif
    <section class="section-block dashboard-connection" aria-labelledby="form-connection-title">
        <div class="dashboard-section-heading"><h2 id="form-connection-title">{{ __('Test Connection') }}</h2></div>
        <div class="dashboard-connection-fields">
            <div class="form-group">
                <label for="upstream_method">{{ __('Method') }}</label>
                <select id="upstream_method" name="upstream_method"><option>POST</option></select>
            </div>
            <div class="form-group">
                <label for="destination_url">{{ __('Destination URL') }}</label>
                <input type="url" id="destination_url" name="destination_url" value="{{ old('destination_url', $form->destination_url ?? '') }}" placeholder="https://n8n.example.com/webhook/…" required>
            </div>
            <button type="button" class="btn btn-primary" data-test-connection>{{ __('Run Test Call') }}</button>
        </div>
        <details @if (old('credential_id', $form->credential_id ?? null) || $errors->has('credential_id')) open @endif>
            <summary>{{ __('Connection settings') }}</summary>
            <div class="interface-fields">
                <div class="form-group">
                    <label for="credential_id">{{ __('Credential (Optional)') }}</label>
                    <select id="credential_id" name="credential_id">
                        <option value="">{{ __('-- No Authentication --') }}</option>
                        @foreach ($credentials as $credential)
                            <option value="{{ $credential->id }}" @selected(old('credential_id', $form->credential_id ?? null) == $credential->id)>{{ $credential->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="response_filters">{{ __('Response Key Filters (Optional)') }}</label>
                    <input type="text" id="response_filters" name="response_filters" value="{{ old('response_filters', implode(', ', $form->response_filters ?? [])) }}">
                </div>
                <div class="form-group">
                    <label for="success_message">{{ __('Success Message') }}</label>
                    <input type="text" id="success_message" name="success_message" value="{{ old('success_message', $form->success_message ?? __('Request sent successfully.')) }}">
                </div>
                <div class="form-group">
                    <label for="redirect_url">{{ __('Redirect URL (Optional)') }}</label>
                    <input type="url" id="redirect_url" name="redirect_url" value="{{ old('redirect_url', $form->redirect_url ?? '') }}">
                </div>
            </div>
        </details>
        <p data-test-status role="status" hidden></p>
    </section>

    <section aria-label="{{ __('Form Fields') }}">
        <div class="dashboard-section-heading editor-switch">
            <h2>{{ __('Form Fields') }}</h2>
            <button type="button" class="btn btn-sm" data-toggle-dashboard-json aria-pressed="false" aria-controls="dashboard-json">{{ __('Advanced (JSON)') }}</button>
        </div>
        <div id="visual-builder-container"></div>
        <div id="dashboard-json" class="section-block" hidden>
            <label for="config">{{ __('Form configuration JSON') }}</label>
            <textarea name="config" id="config" rows="14" spellcheck="false">{{ old('config', json_encode($form->config ?? ['fields' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
            <p data-json-status role="alert" hidden></p>
        </div>
    </section>

    <section class="section-block dashboard-publication" aria-labelledby="form-publication-title">
        <h2 id="form-publication-title">{{ __('Publication') }}</h2>
        <div class="interface-fields">
            <div class="form-group">
                <label for="slug">{{ __('URL Slug') }}</label>
                <input type="text" name="slug" id="slug" value="{{ old('slug', $form->slug ?? '') }}" required>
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
        <label class="interface-check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $form->is_published ?? false))>{{ __('Publish this form') }}</label>
        <p class="screen-subtitle">{{ __('If unchecked, the page stays unpublished. Users with editing permission can manage it in the panel.') }}</p>
    </section>

    @if ($admin && $editing)
        @include('panel.pages.partials.permissions', ['object' => $form])
    @endif
</form>
