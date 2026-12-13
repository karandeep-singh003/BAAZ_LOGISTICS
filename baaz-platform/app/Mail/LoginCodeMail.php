<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** One-time sign-in code for the internal team portals (sent with Laravel's mailer: set MAIL_* in .env for real delivery). */
class LoginCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your BAAZ sign-in code: '.$this->code);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.login-code', text: 'mail.login-code-text');
    }
}
