<?php

namespace App\Support;

use App\Mail\WelcomeCustomer;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Every order belongs to a customer account. A guest who checks out gets
 * one made from the checkout details (or the order joins the account that
 * already uses that email), so they can track it and reorder later.
 */
class CustomerAccounts
{
    /**
     * The account an order from these checkout details belongs to.
     * Returns [user|null, created]. Admin accounts are never linked.
     */
    public static function forCheckout(array $details): array
    {
        $email = strtolower(trim($details['email']));
        $existing = User::where('email', $email)->first();

        if ($existing) {
            return [$existing->isAdmin() ? null : $existing, false];
        }

        $user = User::create([
            'name' => $details['name'],
            'email' => $email,
            // The mobile number is unique per account; if another account already has it, leave it off this one.
            'phone' => User::where('phone', $details['phone'])->exists() ? null : $details['phone'],
            'password' => Str::random(40),
            'role' => 'customer',
        ]);

        return [$user, true];
    }

    /** Welcome email. An account made at checkout gets a link to choose its password. */
    public static function sendWelcome(User $user, bool $madeAtCheckout = false): void
    {
        try {
            $link = $madeAtCheckout
                ? route('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email])
                : null;

            Mail::to($user->email, $user->name)->send(new WelcomeCustomer($user, $link));
        } catch (\Throwable $e) {
            // The account exists either way; a mail problem must not break sign-up or checkout.
            Log::warning('Welcome mail failed', ['user' => $user->id, 'error' => $e->getMessage()]);
        }
    }
}
