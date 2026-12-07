<nav class="locale-switcher" aria-label="{{ __('Language') }}">
    @foreach (['en' => 'English', 'es' => 'Español'] as $locale => $label)
        <a href="{{ request()->fullUrlWithQuery(['lang' => $locale]) }}" lang="{{ $locale }}"
            aria-label="{{ $label }}" @if (app()->getLocale() === $locale) aria-current="true" @endif>{{ strtoupper($locale) }}</a>
    @endforeach
</nav>
