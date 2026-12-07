@extends('layouts.guest')

@section('content')
    @auth
        @include('partials.home.user-portal')
    @else
        @include('partials.home.guest-landing')
    @endauth
@endsection
