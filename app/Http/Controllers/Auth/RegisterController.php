<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Show the registration form.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Create a new user account.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Role defaults to "user"; the profile is created automatically (User::booted)
        $user = User::create([...$data, 'role' => 'user', 'is_active' => true]);
        $locale = $request->session()->get('locale', config('app.locale'));
        $theme = $request->session()->get('theme', 'light');
        $user->profile()->update([
            'locale' => in_array($locale, ['en', 'ar'], true) ? $locale : config('app.locale'),
            'theme' => in_array($theme, ['light', 'dark'], true) ? $theme : 'light',
        ]);
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('login_welcome', $user->display_name);

        return redirect()->route('dashboard');
    }
}
