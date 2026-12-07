@extends('layouts.guest')

@section('content')
    <div class="{{ $page->type === 'form' ? 'container container-sm' : 'welcome-portal-container' }}">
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
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@8.10.0/dist/apexcharts.min.js"
        integrity="sha384-cJlvWpbmoXz6e0KOjuGvRvPAmpbT2/pv/487Wnp9XYCilJSYY343+MEW4+Ivil2k" crossorigin="anonymous"></script>
    <script src="{{ asset('js/front.js') }}?v={{ time() }}"></script>
@endpush
