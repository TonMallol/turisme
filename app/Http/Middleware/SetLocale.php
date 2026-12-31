<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $availableLocales */
        $availableLocales = config('app.available_locales', ['en', 'ca']);
        $defaultLocale = (string) config('app.locale', 'en');

        $routeLocale = $request->route('locale');

        if (is_string($routeLocale) && in_array($routeLocale, $availableLocales, true)) {
            $locale = $routeLocale;

            if ($request->hasSession()) {
                $request->session()->put('locale', $locale);
            }
        } else {
            $locale = $this->resolveFromReferer($request, $availableLocales)
                ?? $this->resolveFromSession($request, $availableLocales)
                ?? (in_array($defaultLocale, $availableLocales, true) ? $defaultLocale : $availableLocales[0]);
        }

        App::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return $next($request);
    }

    /**
     * Resolve the locale from the Referer header on same-origin Livewire updates.
     *
     * @param  list<string>  $availableLocales
     */
    private function resolveFromReferer(Request $request, array $availableLocales): ?string
    {
        if (! $request->hasHeader('X-Livewire')) {
            return null;
        }

        $referer = $request->headers->get('referer');

        if (! is_string($referer) || $referer === '') {
            return null;
        }

        $refererHost = parse_url($referer, PHP_URL_HOST);

        if ($refererHost !== null && $refererHost !== $request->getHost()) {
            return null;
        }

        $path = (string) parse_url($referer, PHP_URL_PATH);
        $firstSegment = explode('/', trim($path, '/'))[0] ?? '';

        return in_array($firstSegment, $availableLocales, true) ? $firstSegment : null;
    }

    /**
     * @param  list<string>  $availableLocales
     */
    private function resolveFromSession(Request $request, array $availableLocales): ?string
    {
        if (! $request->hasSession()) {
            return null;
        }

        $sessionLocale = $request->session()->get('locale');

        return is_string($sessionLocale) && in_array($sessionLocale, $availableLocales, true)
            ? $sessionLocale
            : null;
    }
}
