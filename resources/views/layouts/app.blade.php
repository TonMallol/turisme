<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name', 'Turisme') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="bg-body-tertiary min-vh-100 d-flex flex-column">
        <header>
            <nav class="navbar navbar-expand-md bg-body border-bottom shadow-sm" aria-label="Navegació principal">
                <div class="container-fluid px-3 px-lg-4">
                    <a class="navbar-brand fw-semibold" href="{{ url('/') }}">
                        {{ config('app.name', 'Turisme') }}
                    </a>
                    <button
                        class="navbar-toggler"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#mainNavbar"
                        aria-controls="mainNavbar"
                        aria-expanded="false"
                        aria-label="Obre o tanca el menú"
                    >
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="mainNavbar">
                        <ul class="navbar-nav me-auto mb-2 mb-md-0">
                            <li class="nav-item">
                                <a
                                    class="nav-link @if (request()->routeIs('flights-page')) active @endif"
                                    @if (request()->routeIs('flights-page')) aria-current="page" @endif
                                    href="{{ route('flights-page') }}"
                                >
                                    Vols
                                </a>
                            </li>
                        </ul>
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
