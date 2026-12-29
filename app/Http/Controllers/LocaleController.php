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

        return back();
    }
}
