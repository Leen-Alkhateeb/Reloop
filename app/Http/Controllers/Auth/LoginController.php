<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // "is_active" is part of the credentials, so deactivated users cannot log in
        $attempt = Auth::attempt(
            [...$credentials, 'is_active' => true],
            $request->boolean('remember')
        );

        if (! $attempt) {
            return back()
                ->withErrors(['email' => __('ui.invalid_credentials')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $welcomeName = $request->user()->display_name;
        $request->session()->put('login_welcome', $welcomeName);

        if (! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('warning', __('ui.verify_email_warning'));
        }

        return redirect()->intended(route('dashboard'));
    }
}
