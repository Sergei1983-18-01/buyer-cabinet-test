<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromRequest
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        app()->setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $locale = $request->header('X-Locale')
            ?: $request->getPreferredLanguage(['ru', 'en'])
            ?: $request->user('sanctum')?->locale
            ?: $request->user()?->locale
            ?: config('app.locale');

        $locale = strtolower(substr((string) $locale, 0, 2));

        return in_array($locale, ['ru', 'en'], true) ? $locale : 'ru';
    }
}
