<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['nullable', 'in:en,ar'],
            'theme' => ['nullable', 'in:light,dark'],
        ]);

        if (isset($data['locale'])) {
            $request->session()->put('locale', $data['locale']);
            $request->user()?->profile?->update(['locale' => $data['locale']]);
        }

        if (isset($data['theme'])) {
            $request->session()->put('theme', $data['theme']);
            $request->user()?->profile?->update(['theme' => $data['theme']]);
        }

        return back();
    }
}
