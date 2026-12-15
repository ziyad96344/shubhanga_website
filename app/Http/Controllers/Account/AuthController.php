<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Cart;
use App\Support\CustomerAccounts;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Customer sign-in. Customers sign in with email or mobile number plus a
 * password; admins keep their own login at /admin/login.
 */
class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $this->rememberNext($request);

        return view('account.auth.login');
    }

    /** ?next=/checkout sends the customer back there after signing in (same-site paths only). */
    private function rememberNext(Request $request): void
    {
        $next = (string) $request->query('next');
        if (str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! str_contains($next, '\\')) {
            $request->session()->put('url.intended', url($next));
        }
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string'],
        ], ['required' => 'Please fill in this field.']);

        $login = trim($data['login']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $value = $field === 'phone' ? substr(preg_replace('/\D/', '', $login), -10) : strtolower($login);

        if (! Auth::attempt([$field => $value, 'password' => $data['password'], 'blocked_at' => null], $request->boolean('remember'))) {
            return back()->withErrors(['login' => 'That email or mobile number and password do not match.'])->onlyInput('login');
        }

        return $this->signedIn($request);
    }

    public function showRegister(Request $request)
    {
        $this->rememberNext($request);

        return view('account.auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'required' => 'Please fill in this field.',
            'email.unique' => 'An account with this email already exists. Sign in instead.',
            'phone.unique' => 'An account with this mobile number already exists. Sign in instead.',
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $user = User::create($data + ['role' => 'customer']);

        Auth::login($user, true);
        CustomerAccounts::sendWelcome($user);

        return $this->signedIn($request, 'Welcome, '.$user->firstName().'. Your account is ready.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('account.auth.forgot');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']], ['required' => 'Please fill in this field.']);

        Password::sendResetLink(['email' => strtolower($request->email)]);

        // Same answer whether or not the email exists, so accounts cannot be probed.
        return back()->with('status', 'If an account uses that email, a reset link is on its way. It works for 60 minutes.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('account.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['password.confirmed' => 'The two passwords do not match.']);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                // Sign out every device that was using the account before this reset.
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                }
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'This reset link is invalid or has expired. Ask for a new one.']);
        }

        return redirect()->route('login')->with('status', 'Password changed. Sign in with your new password.');
    }

    private function signedIn(Request $request, ?string $message = null)
    {
        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Cart::mergeForUser($user);

        $fallback = $user->isStaff() ? route('admin.dashboard') : route('account.dashboard');

        return redirect()->intended($fallback)->with('status', $message ?? 'Welcome back, '.$user->firstName().'.');
    }
}
