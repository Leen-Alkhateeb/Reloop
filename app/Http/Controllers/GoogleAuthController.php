<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors(['google' => __('ui.google_not_configured')]);
        }
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        if ($request->query('error') === 'access_denied') {
            return redirect()->route('login')->withErrors(['google' => __('ui.google_cancelled')]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')->withErrors(['google' => __('ui.google_cancelled_expired')]);
        } catch (\Throwable $exception) {
            Log::warning('Google OAuth callback failed.', ['exception' => get_class($exception)]);
            return redirect()->route('login')->withErrors(['google' => __('ui.google_failed')]);
        }

        $email = strtolower((string) $googleUser->getEmail());
        $googleId = (string) $googleUser->getId();
        $emailVerified = (bool) data_get($googleUser->user, 'verified_email', false);
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $googleUser->getName() || $googleId === '') {
            return redirect()->route('login')->withErrors(['google' => __('ui.google_missing_profile')]);
        }

        $linkedUser = User::where('google_id', $googleId)->first();
        if ($linkedUser && $request->user() && $linkedUser->id !== $request->user()->id) {
            return redirect()->route('login')->withErrors(['google' => __('ui.google_already_linked_to_another_account')]);
        }

        if ($request->user()) {
            if (! $emailVerified) {
                return redirect()->route('user.profile.edit')->withErrors(['google' => __('ui.google_verify_before_link')]);
            }
            $user = $request->user();
            $emailOwner = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($emailOwner && $emailOwner->id !== $user->id) {
                return redirect()->route('user.profile.edit')->withErrors(['google' => __('ui.google_email_owned')]);
            }
            if ($linkedUser && $linkedUser->id !== $user->id) {
                return redirect()->route('user.profile.edit')->withErrors(['google' => __('ui.google_already_linked_elsewhere')]);
            }
            $user->update(['google_id' => $googleId]);
        } elseif ($linkedUser) {
            $user = $linkedUser;
        } else {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($user && ! $emailVerified) {
                return redirect()->route('login')->withErrors(['google' => __('ui.google_verify_existing')]);
            }
            if ($user && ! $user->is_active) {
                return redirect()->route('login')->withErrors(['email' => __('ui.account_deactivated')]);
            }
            if ($user && $user->google_id && $user->google_id !== $googleId) {
                return redirect()->route('login')->withErrors(['google' => __('ui.google_email_linked_different')]);
            }
            if (! $user && ! $emailVerified) {
                return redirect()->route('login')->withErrors(['google' => __('ui.google_verify_for_signup')]);
            }
            if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $email,
                'google_id' => $googleId,
                'password' => bcrypt(str()->random(32)),
                'email_verified_at' => now(),
                'role' => 'user',
                'is_active' => true,
            ]);
            $locale = $request->session()->get('locale', config('app.locale'));
            $theme = $request->session()->get('theme', 'light');
            $user->profile()->update([
                'locale' => in_array($locale, ['en', 'ar'], true) ? $locale : config('app.locale'),
                'theme' => in_array($theme, ['light', 'dark'], true) ? $theme : 'light',
            ]);
            } else {
                $user->update(['google_id' => $googleId, 'email_verified_at' => $user->email_verified_at ?: now()]);
            }
        }

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors(['email' => __('ui.account_deactivated')]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        return redirect()->route('dashboard');
    }
}
