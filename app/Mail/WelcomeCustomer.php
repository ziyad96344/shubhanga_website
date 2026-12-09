<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when an account is created: from the sign-up page, or automatically
 * at checkout. An account made at checkout has no password the customer
 * knows, so the email carries a link to choose one.
 */
class WelcomeCustomer extends Mailable
{
    public function __construct(public User $user, public ?string $setPasswordUrl = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to '.config('site.full_name').', your account is ready');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.welcome', with: [
            'user' => $this->user,
            'setPasswordUrl' => $this->setPasswordUrl,
            'accountUrl' => route('account.dashboard'),
            'loginUrl' => route('login'),
        ]);
    }
}
