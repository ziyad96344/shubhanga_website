<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short email: a few lines, an optional list and an optional button. */
class Notice extends Mailable
{
    public function __construct(public string $about, public array $lines, public array $list = [], public ?string $button = null, public ?string $link = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->about.' | '.config('site.full_name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.notice');
    }
}
