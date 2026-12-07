@extends('layouts.guest')

@section('content')
    <div class="{{ $page->type === 'form' ? 'container container-sm interface-form' : 'interface-dashboard' }}">
        @if($page->type === 'form')
            <x-front.form :config="$page->config ?? []" :slug="$page->slug" />
        @elseif($page->type === 'dashboard')
            <x-front.dashboard :config="$page->config ?? []" :slug="$page->slug" :refresh-rate="$page->refresh_rate"
                :page-id="$page->id" :can-edit="Auth::check() && Auth::user()->can('update', $page)" />
        @else
            <div class="alert alert-error">
                Unknown page type: {{ $page->type }}
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    @vite('resources/js/front.js')
@endpush
