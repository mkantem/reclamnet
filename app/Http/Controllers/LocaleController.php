<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(User::LOCALES)],
        ]);

        $locale = $data['locale'];
        $request->session()->put('locale', $locale);

        $user = $request->user();
        if ($user instanceof User) {
            $user->update(['locale' => $locale]);
        }

        $fallback = $request->user() ? route('home') : route('landing');
        $candidate = $request->headers->get('referer');

        if (! is_string($candidate) || trim($candidate) === '') {
            $candidate = url()->previous($fallback);
        }

        if ($this->isSafeRedirectUrl($candidate, $request)) {
            return redirect()->to($candidate);
        }

        return redirect()->to($fallback);
    }

    private function isSafeRedirectUrl(string $url, Request $request): bool
    {
        if (str_contains($url, '\\')) {
            return false;
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : null;
        $host = isset($parts['host']) ? strtolower($parts['host']) : null;

        if (! in_array($scheme, ['http', 'https'], true) || $host === null) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return $host === strtolower($request->getHost());
    }
}
