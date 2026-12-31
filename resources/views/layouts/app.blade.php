@php
    $currentLocale = app()->getLocale();
    $defaultLocale = (string) config('app.fallback_locale', 'en');
    /** @var list<string> $availableLocales */
    $availableLocales = config('app.available_locales', ['en', 'ca']);

    $currentRoute = request()->route();
    $routeName = $currentRoute?->getName();
    $routeParameters = $currentRoute?->parameters() ?? [];

    $alternateUrls = [];

    foreach ($availableLocales as $locale) {
        $alternateUrls[$locale] = $routeName !== null
            ? route($routeName, [...$routeParameters, 'locale' => $locale])
            : url('/'.$locale);
    }

    $canonicalUrl = $alternateUrls[$currentLocale] ?? url()->current();
    $defaultUrl = $alternateUrls[$defaultLocale] ?? url('/'.$defaultLocale);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name', 'Turisme') }}</title>
        <meta name="description" content="{{ $metaDescription ?? __('app.meta_description') }}">

        <link rel="canonical" href="{{ $canonicalUrl }}">
        @foreach ($alternateUrls as $locale => $url)
            <link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ $defaultUrl }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="bg-body-tertiary min-vh-100 d-flex flex-column">
        <header>
            <nav class="navbar navbar-expand-md bg-body border-bottom shadow-sm" aria-label="{{ __('app.nav_label') }}">
                <div class="container-fluid px-3 px-lg-4">
                    <a class="navbar-brand fw-semibold" href="{{ route('flights-page', ['locale' => $currentLocale]) }}">
                        {{ config('app.name', 'Turisme') }}
                    </a>
                    <button
                        class="navbar-toggler"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#mainNavbar"
                        aria-controls="mainNavbar"
                        aria-expanded="false"
                        aria-label="{{ __('app.toggle_menu') }}"
                    >
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="mainNavbar">
                        <ul class="navbar-nav me-auto mb-2 mb-md-0">
                            <li class="nav-item">
                                <a
                                    class="nav-link @if (request()->routeIs('flights-page')) active @endif"
                                    @if (request()->routeIs('flights-page')) aria-current="page" @endif
                                    href="{{ route('flights-page', ['locale' => $currentLocale]) }}"
                                >
                                    {{ __('app.nav_flights') }}
                                </a>
                            </li>
                        </ul>

                        <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('app.language_switcher') }}">
                            @foreach ($alternateUrls as $locale => $url)
                                <a
                                    href="{{ $url }}"
                                    hreflang="{{ $locale }}"
                                    class="btn {{ $currentLocale === $locale ? 'btn-primary' : 'btn-outline-secondary' }}"
                                    @if ($currentLocale === $locale) aria-current="true" @endif
                                    title="{{ __('app.locale_names.'.$locale) }}"
                                >
                                    {{ strtoupper($locale) }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <main class="flex-grow-1">
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
