<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['en', 'fa'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $queryLocale = $request->query('lang');
        if (is_string($queryLocale) && in_array($queryLocale, self::SUPPORTED_LOCALES, true)) {
            $request->session()->put('edvora_lang', $queryLocale);
            Cookie::queue('edvora_lang', $queryLocale, 60 * 24 * 365, '/', null, null, false, false, 'Lax');
            return $queryLocale;
        }

        $sessionLocale = $request->hasSession() ? $request->session()->get('edvora_lang') : null;
        if (is_string($sessionLocale) && in_array($sessionLocale, self::SUPPORTED_LOCALES, true)) {
            return $sessionLocale;
        }

        $cookieLocale = $request->cookie('edvora_lang');
        if (is_string($cookieLocale) && in_array($cookieLocale, self::SUPPORTED_LOCALES, true)) {
            if ($request->hasSession()) {
                $request->session()->put('edvora_lang', $cookieLocale);
            }
            return $cookieLocale;
        }

        $defaultLocale = config('app.locale', 'en');
        return in_array($defaultLocale, self::SUPPORTED_LOCALES, true) ? $defaultLocale : 'en';
    }
}
