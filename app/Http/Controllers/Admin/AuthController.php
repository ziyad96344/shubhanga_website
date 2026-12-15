<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::user()?->isStaff()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if (Auth::attempt(['email' => strtolower(trim($credentials['email'])), 'password' => $credentials['password'], 'blocked_at' => null], $request->boolean('remember'))) {
            $request->session()->regenerate();

            if (! Auth::user()->isStaff()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => 'This account does not have admin access.'])->onlyInput('email');
            }

            Auth::user()->forceFill(['last_login_at' => now()])->saveQuietly();
            ActivityLog::record('Signed in');

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors(['email' => 'Email or password is incorrect.'])->onlyInput('email');
    }

    public function twoFactorForm(Request $request)
    {
        return $request->user()->two_factor_secret && $request->session()->get('two_factor') !== $request->user()->id
            ? view('admin.auth.two-factor') : redirect()->route('admin.dashboard');
    }

    /** The second step: a code from the phone, or a recovery code that works once. */
    public function twoFactor(Request $request)
    {
        $user = $request->user();
        $code = trim((string) $request->validate(['code' => ['required', 'string', 'max:20']])['code']);
        $saved = $user->two_factor_codes ?? [];
        $hash = hash('sha256', strtolower($code));

        if (in_array($hash, $saved, true)) {
            $user->forceFill(['two_factor_codes' => array_values(array_diff($saved, [$hash]))])->save();
            ActivityLog::record('Signed in with a recovery code');
        } elseif (! $user->two_factor_secret || ! Totp::check($user->two_factor_secret, $code)) {
            return back()->withErrors(['code' => 'That code is not right. Try the next one.']);
        }
        $request->session()->regenerate();
        $request->session()->put('two_factor', $user->id);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
