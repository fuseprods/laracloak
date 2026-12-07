@if ($exception->getStatusCode() === 500 && (config('app.debug') || ! app()->isProduction()))
    {{-- Laravel registers its original error view directory last. Keep its 500 view outside production. --}}
    {!! view()->file(last(view()->getFinder()->getHints()['errors']).'/minimal.blade.php')->render() !!}
@else
    @include('errors.scene')
@endif
