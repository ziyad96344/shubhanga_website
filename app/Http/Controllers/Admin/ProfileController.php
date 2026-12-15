<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The signed-in admin's own name, email, password and two-step sign-in. */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        // A new secret waits in the session until the first code proves the app has it.
        $secret = $user->two_factor_secret ? null : $request->session()->remember('two_factor_new', fn () => Totp::newSecret());

        return view('admin.profile', compact('user', 'secret'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'your_password' => [Rule::requiredIf($request->email !== $user->email), 'nullable', 'current_password'],
        ], ['your_password.required' => 'Type your password to change the email.', 'your_password.current_password' => 'This is not your password.']);
        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        return back()->with('success', 'Your details are saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'This is not your current password.',
            'password.confirmed' => 'The two new passwords do not match.',
            'password.different' => 'Choose a password different from the current one.',
        ]);

        $user = $request->user();
        $user->update(['password' => $data['password']]);
        $user->signOutEverywhere($request->session()->getId());

        return back()->with('success', 'Password changed. Other devices have been signed out.');
    }

    public function enableTwoFactor(Request $request)
    {
        $secret = $request->session()->get('two_factor_new');
        $code = $request->validateWithBag('two', ['code' => ['required', 'string', 'max:10']])['code'];
        if (! $secret || ! Totp::check($secret, $code)) {
            return back()->withErrors(['code' => 'That code did not match. Check the time on your phone and try the next code.'], 'two');
        }

        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $request->user()->forceFill(['two_factor_secret' => $secret, 'two_factor_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();
        $request->session()->forget('two_factor_new');
        $request->session()->put('two_factor', $request->user()->id);

        return back()->with('success', 'Two-step sign-in is on.')->with('recovery_codes', $codes);
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validateWithBag('two', ['your_password' => ['required', 'current_password']], ['your_password.current_password' => 'This is not your password.']);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_codes' => null])->save();

        return back()->with('success', 'Two-step sign-in is off.');
    }
}
