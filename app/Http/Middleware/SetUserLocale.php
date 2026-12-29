<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $user = $request->user();

        if ($user instanceof User && in_array($user->locale, User::LOCALES, true)) {
            return $user->locale;
        }

        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get('locale');

            if (is_string($sessionLocale) && in_array($sessionLocale, User::LOCALES, true)) {
                return $sessionLocale;
            }
        }

        $acceptLanguage = $request->header('Accept-Language');

        if (is_string($acceptLanguage) && trim($acceptLanguage) !== '') {
            $preferred = $request->getPreferredLanguage(User::LOCALES);

            if (is_string($preferred) && in_array($preferred, User::LOCALES, true)) {
                return $preferred;
            }
        }

        return 'en';
    }
}
